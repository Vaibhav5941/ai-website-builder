<?php

namespace App\Services;

use App\Core\SectionSchema;
use App\Core\SiteComposer;
use App\Models\BusinessProject;
use App\Models\WebsitePage;
use App\Models\WebsiteSection;
use App\Models\WebsiteVersion;
use App\Services\Gemini\GeminiException;
use App\Services\Gemini\WebsiteCopywriter;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class WebsiteService
{
    public function __construct(private FactService $facts, private WebsiteCopywriter $writer) {}

    /**
     * Gemini is called before anything is written, so a failure leaves the current website untouched.
     *
     * @return array<int,string> copy rejected by the grounding check
     */
    public function generate(BusinessProject $project, string $guidance = ''): array
    {
        $facts = $this->facts->approved($project);
        $profile = $project->profile()->firstOrFail();
        $business = ['name' => $project->name, 'city' => $profile->city, 'category' => $profile->category];
        $photos = $project->files()->where('kind', 'photo')->where('use_on_site', true)->orderBy('id')->get();
        $skeleton = SiteComposer::skeleton($business, $this->asArrays($facts), $photos->isNotEmpty());

        $data = $this->promptData($business, $facts);
        $data['design'] = ['style' => $project->theme_style, 'colour_palette' => $project->palette];
        $data['owner_photos'] = $photos->map(fn ($p) => $p->alt_text ?: 'Owner photo')->all();
        $ai = $this->writer->write($project, array_column($skeleton, 'type'), $data, 'generate_website', true, $guidance);

        $corpus = $this->corpus($business, $facts);
        $rejected = [];
        $applied = 0;
        foreach ($skeleton as &$section) {
            $result = SiteComposer::applyCopy($section['type'], $section['content'], $ai[$section['type']] ?? null, $corpus);
            $section['content'] = $result['content'];
            $rejected = array_merge($rejected, $result['rejected']);
            $applied += $result['applied'];
        }
        unset($section);
        // A reply with no usable text is a failure, not a "successful" generation of fallbacks.
        if ($applied === 0) {
            throw GeminiException::make('invalid_response');
        }
        $meta = SiteComposer::applyCopy('hero', ['headline' => $project->name.' | '.$profile->city, 'subheadline' => ''],
            ['headline' => $ai['meta']['title'] ?? null, 'subheadline' => $ai['meta']['description'] ?? null], $corpus)['content'];

        DB::transaction(function () use ($project, $skeleton, $meta) {
            $page = $project->pages()->where('page_key', 'home')->first();
            if ($page) {
                $project->versions()->create(['type' => 'backup', 'payload' => $this->snapshot($project)]);
                $page->sections()->delete();
            }
            $page ??= $project->pages()->make(['page_key' => 'home']);
            $page->fill(['title' => $meta['headline'], 'meta_description' => $meta['subheadline']])->save();
            foreach ($skeleton as $i => $section) {
                $page->sections()->create(['type' => $section['type'], 'content' => $section['content'], 'position' => $i + 1]);
            }
            // Pending proposals belonged to the replaced sections.
            $project->versions()->where('type', 'section_proposal')->delete();
            $project->touchDraft();
        });

        return $rejected;
    }

    /**
     * Creates a proposal for one section. Nothing changes until the owner accepts it.
     *
     * @return array{version:WebsiteVersion, rejected:array<int,string>}
     */
    public function proposeSection(BusinessProject $project, WebsiteSection $section, string $guidance = ''): array
    {
        $facts = $this->facts->approved($project);
        $profile = $project->profile()->firstOrFail();
        $business = ['name' => $project->name, 'city' => $profile->city, 'category' => $profile->category];
        $data = $this->promptData($business, $facts);
        $data['current_section'] = array_intersect_key($section->content,
            array_flip([...SectionSchema::SECTIONS[$section->type]['ai'], 'items']));

        $ai = $this->writer->write($project, [$section->type], $data, 'regenerate_section', false, $guidance);
        $result = SiteComposer::applyCopy($section->type, $section->content, $ai[$section->type] ?? null, $this->corpus($business, $facts));
        if ($result['applied'] === 0) {
            throw GeminiException::make('invalid_response');
        }
        $project->versions()->where('website_section_id', $section->id)->where('type', 'section_proposal')->delete();
        $version = $project->versions()->create([
            'website_section_id' => $section->id, 'type' => 'section_proposal', 'status' => 'proposed',
            'payload' => ['content' => $result['content'], 'base' => $section->content],
        ]);

        return ['version' => $version, 'rejected' => $result['rejected']];
    }

    /** The complete, self-contained description of a website, used for preview and publishing. */
    public function snapshot(BusinessProject $project): array
    {
        /** @var WebsitePage|null $page */
        $page = $project->pages()->where('page_key', 'home')->first();
        $photos = $project->files()->where('kind', 'photo')->where('use_on_site', true)->orderBy('id')->get();
        $sections = $page ? $page->sections()->where('is_visible', true)->get() : collect();

        return [
            'business_name' => $project->name,
            'category' => $project->profile()->value('category') ?? 'other',
            'style' => $project->theme_style,
            'palette' => $project->palette,
            'title' => $page?->title ?: $project->name,
            'meta_description' => (string) $page?->meta_description,
            'photos' => $photos->map(fn ($p) => ['id' => $p->id, 'alt' => $p->alt_text ?: "Photo from {$project->name}"])->all(),
            'sections' => $sections->map(fn ($s) => [
                'type' => $s->type, 'content' => $s->content,
                'image_id' => $photos->contains('id', $s->image_file_id) ? $s->image_file_id : null,
            ])->all(),
        ];
    }

    private function asArrays(Collection $facts): array
    {
        return $facts->map(fn ($f) => $f->only(['fact_key', 'item_label', 'value']))->all();
    }

    private function promptData(array $business, Collection $facts): array
    {
        return [
            'business' => $business,
            'approved_facts' => $facts->map(fn ($f) => array_filter([
                'type' => $f->fact_key, 'item' => $f->item_label, 'value' => $f->value, 'source' => $f->source_ref,
            ]))->all(),
        ];
    }

    /** Text that AI claims are checked against. Testimonials are excluded: a customer's praise is not our claim. */
    private function corpus(array $business, Collection $facts): string
    {
        return implode("\n", [$business['name'], $business['city'],
            ...$facts->where('fact_key', '!=', 'testimonial')->map(fn ($f) => trim($f->item_label.' '.$f->value))->all()]);
    }
}
