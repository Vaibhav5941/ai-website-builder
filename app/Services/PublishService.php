<?php

namespace App\Services;

use App\Core\SiteComposer;
use App\Models\BusinessProject;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PublishService
{
    public function __construct(private WebsiteService $websites, private FactService $facts) {}

    /** @return array<int,string> reasons publishing is not yet allowed */
    public function blockers(BusinessProject $project): array
    {
        $this->facts->syncConflicts($project);
        $snapshot = $this->websites->snapshot($project);
        $blockers = [];
        if ($snapshot['sections'] === []) {
            $blockers[] = 'Generate your website and keep at least one section visible.';
        }
        if ($project->conflicts()->where('status', 'open')->exists()) {
            $blockers[] = 'Resolve all conflicting information on the Review facts page.';
        }
        $rejected = $project->facts()->where(fn ($q) => $q->where('status', 'rejected')
            ->orWhereHas('source', fn ($s) => $s->where('match_status', '!=', 'matched')))
            ->get()->map->only(['fact_key', 'value'])->all();
        $approved = $this->facts->approved($project)->map->only(['fact_key', 'value'])->all();
        foreach (SiteComposer::rejectedValuesInUse($snapshot['sections'], $rejected, $approved) as $value) {
            $blockers[] = "Your website still shows information you have not approved. Edit or remove it: $value";
        }

        return $blockers;
    }

    public function publish(BusinessProject $project): void
    {
        $blockers = $this->blockers($project);
        if ($blockers !== []) {
            throw ValidationException::withMessages(['publish' => $blockers]);
        }
        for ($try = 0; $try < 3; $try++) {
            try {
                DB::transaction(function () use ($project) {
                    $locked = BusinessProject::whereKey($project->id)->lockForUpdate()->firstOrFail();
                    $locked->slug ??= $this->uniqueSlug($locked);
                    $version = $locked->versions()->create(['type' => 'publication', 'payload' => $this->websites->snapshot($locked)]);
                    $now = now();
                    $locked->forceFill(['status' => 'published', 'published_version_id' => $version->id,
                        'published_at' => $now, 'draft_updated_at' => $now])->save();
                    $locked->publications()->create(['website_version_id' => $version->id, 'user_id' => $locked->user_id,
                        'action' => 'publish', 'slug' => $locked->slug]);
                });
                $project->refresh();

                return;
            } catch (UniqueConstraintViolationException $e) {
                // Another project claimed the slug between the check and the save.
                if ($try === 2) {
                    throw $e;
                }
            }
        }
    }

    public function unpublish(BusinessProject $project): void
    {
        if (! $project->isPublished()) {
            return;
        }
        DB::transaction(function () use ($project) {
            $project->publications()->create(['website_version_id' => $project->published_version_id,
                'user_id' => $project->user_id, 'action' => 'unpublish', 'slug' => $project->slug]);
            $project->forceFill(['status' => 'draft', 'published_version_id' => null])->save();
        });
    }

    private function uniqueSlug(BusinessProject $project): string
    {
        $base = Str::limit(Str::slug($project->name.' '.$project->profile()->value('city')), 150, '');
        $base = trim($base, '-') ?: 'site';
        $slug = $base;
        for ($n = 2; BusinessProject::where('slug', $slug)->exists(); $n++) {
            $slug = "$base-$n";
        }

        return $slug;
    }
}
