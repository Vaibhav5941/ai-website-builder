<?php

namespace App\Services;

use App\Core\ConflictFinder;
use App\Core\FactNormalizer;
use App\Models\BusinessProject;
use App\Models\BusinessSource;
use App\Models\ExtractedFact;
use App\Models\FactConflict;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class FactService
{
    /**
     * Stores facts for one source. Earlier decisions survive re-research: an identical
     * fact keeps its status.
     */
    public function replaceSourceFacts(BusinessProject $project, BusinessSource $source, array $facts, string $status = 'pending'): int
    {
        return DB::transaction(function () use ($project, $source, $facts, $status) {
            $signature = fn (string $key, ?string $label, string $value) => FactNormalizer::groupKey($key, $label, $value).'|'.FactNormalizer::value($key, $value);
            $existing = $source->facts()->get()->keyBy(fn ($f) => $signature($f->fact_key, $f->item_label, $f->value));
            $kept = [];
            foreach ($facts as $fact) {
                $sig = $signature($fact['fact_key'], $fact['item_label'] ?? null, $fact['value']);
                if (isset($kept[$sig])) {
                    continue;
                }
                if ($old = $existing->get($sig)) {
                    // Same meaning, so the decision stands, but keep the latest wording.
                    $old->update(['value' => $fact['value'], 'item_label' => $fact['item_label'] ?? null]);
                    $kept[$sig] = $old->id;

                    continue;
                }
                $kept[$sig] = $this->create($project, $source, $fact, $status)->id;
            }
            $source->facts()->whereNotIn('id', array_values($kept))->delete();
            $this->syncConflicts($project);

            return count($kept);
        });
    }

    public function create(BusinessProject $project, BusinessSource $source, array $fact, string $status): ExtractedFact
    {
        return $project->facts()->create([
            'business_source_id' => $source->id,
            'fact_key' => $fact['fact_key'],
            'item_label' => $fact['item_label'] ?? null,
            'value' => $fact['value'],
            'group_key' => FactNormalizer::groupKey($fact['fact_key'], $fact['item_label'] ?? null, $fact['value']),
            'source_type' => $source->type,
            'source_ref' => $source->url ?: $source->label,
            'confidence' => $fact['confidence'] ?? 'medium',
            'status' => $status,
            'evidence' => $fact['evidence'] ?? null,
            'extracted_at' => now(),
        ]);
    }

    public function manualSource(BusinessProject $project): BusinessSource
    {
        return $project->sources()->firstOrCreate(['type' => 'user_input'],
            ['label' => 'Provided by the business owner', 'status' => 'read', 'match_status' => 'matched', 'fetched_at' => now()]);
    }

    /** Opens, reopens and closes conflicts to reflect the current facts. */
    public function syncConflicts(BusinessProject $project): void
    {
        $facts = $project->facts()->fromTrustedSource()->where('status', '!=', 'rejected')->get();
        $found = ConflictFinder::find($facts->map->only(['id', 'fact_key', 'group_key', 'value'])->all());

        foreach ($found as $groupKey => $ids) {
            $sample = $facts->firstWhere('group_key', $groupKey);
            $conflict = $project->conflicts()->firstOrNew(['group_key' => $groupKey]);
            if ($conflict->exists && $conflict->status === 'resolved') {
                // Resolution rejects the losers, so a second live value means new information arrived.
                $conflict->fill(['resolved_fact_id' => null, 'resolved_at' => null]);
            }
            $conflict->fill(['fact_key' => $sample->fact_key, 'item_label' => $sample->item_label, 'status' => 'open'])->save();
        }
        $project->conflicts()->where('status', 'open')->whereNotIn('group_key', array_keys($found))->delete();
    }

    public function resolve(BusinessProject $project, FactConflict $conflict, ?int $factId, ?string $custom): void
    {
        DB::transaction(function () use ($project, $conflict, $factId, $custom) {
            $candidates = $project->facts()->fromTrustedSource()->where('group_key', $conflict->group_key);
            if ($custom !== null) {
                $winner = $this->create($project, $this->manualSource($project), [
                    'fact_key' => $conflict->fact_key, 'item_label' => $conflict->item_label, 'value' => $custom,
                    'confidence' => 'high', 'evidence' => 'Entered by the owner while resolving a conflict',
                ], 'confirmed');
            } else {
                $winner = (clone $candidates)->whereKey($factId)->firstOrFail();
                $winner->update(['status' => 'confirmed']);
            }
            $winnerValue = FactNormalizer::value($winner->fact_key, $winner->value);
            foreach ($candidates->get() as $fact) {
                if (FactNormalizer::value($fact->fact_key, $fact->value) !== $winnerValue) {
                    $fact->update(['status' => 'rejected']);
                }
            }
            $conflict->update(['status' => 'resolved', 'resolved_fact_id' => $winner->id, 'resolved_at' => now()]);
        });
    }

    /**
     * The only facts allowed to reach the website: confirmed by the owner, from a source
     * confirmed to be this business, and not part of an unresolved conflict.
     *
     * @return Collection<int,ExtractedFact>
     */
    public function approved(BusinessProject $project): Collection
    {
        $held = $project->conflicts()->where('status', 'open')->pluck('group_key');

        return $project->facts()->fromTrustedSource()->where('status', 'confirmed')
            ->whereNotIn('group_key', $held)->orderBy('id')->get()
            ->unique(fn ($f) => $f->group_key)->values();
    }

    /** @return array<int,string> important details the owner has not supplied or approved */
    public function missing(BusinessProject $project): array
    {
        $have = $this->approved($project)->pluck('fact_key')->unique()->all();
        $missing = [];
        if (! array_intersect(['phone', 'email'], $have)) {
            $missing[] = 'A phone number or email address, so visitors can reach you';
        }
        if (! in_array('address', $have, true)) {
            $missing[] = 'Address (the location is omitted without it)';
        }
        if (! in_array('hours', $have, true)) {
            $missing[] = 'Business hours (the hours section is omitted without them)';
        }
        if (! array_intersect(['service', 'product', 'price'], $have)) {
            $missing[] = 'At least one service or product';
        }
        if (! array_intersect(['description', 'history'], $have)) {
            $missing[] = 'A short description of the business';
        }

        return $missing;
    }
}
