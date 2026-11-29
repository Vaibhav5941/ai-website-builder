<?php

namespace App\Http\Controllers;

use App\Core\SectionSchema;
use App\Core\SiteTheme;
use App\Models\BusinessProject;
use App\Models\WebsiteSection;
use App\Models\WebsiteVersion;
use App\Services\Gemini\GeminiException;
use App\Services\WebsiteService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class EditorController extends Controller
{
    public function show(BusinessProject $project)
    {
        $page = $project->pages()->where('page_key', 'home')->first();
        if (! $page) {
            return redirect()->route('generate.create', $project)->with('toast', 'Generate your website first.');
        }
        $sections = $page->sections()->get();

        return view('projects.editor', [
            'project' => $project,
            'page' => $page,
            'sections' => $sections,
            'photos' => $project->files()->where('kind', 'photo')->where('use_on_site', true)->get(),
            'addable' => array_diff_key(SectionSchema::SECTIONS, array_flip($sections->pluck('type')->all())),
            'proposals' => $project->versions()->where('type', 'section_proposal')->where('status', 'proposed')
                ->get()->keyBy('website_section_id'),
        ]);
    }

    public function theme(Request $request, BusinessProject $project)
    {
        $data = $request->validate([
            'theme_style' => ['required', Rule::in(array_keys(SiteTheme::STYLES))],
            'palette' => ['required', Rule::in(array_keys(SiteTheme::PALETTES))],
            'title' => ['required', 'string', 'max:150'],
            'meta_description' => ['nullable', 'string', 'max:300'],
        ]);
        $project->update(['theme_style' => $data['theme_style'], 'palette' => $data['palette']]);
        $project->pages()->where('page_key', 'home')->firstOrFail()
            ->update(['title' => $data['title'], 'meta_description' => $data['meta_description'] ?? null]);

        return $this->saved($request, $project, 'Design and page settings saved.');
    }

    public function update(Request $request, BusinessProject $project, WebsiteSection $section)
    {
        $request->validate([
            'content' => ['required', 'array'],
            'content.items' => ['nullable', 'array', 'max:100'],
            'content.email' => ['nullable', 'email', 'max:150'],
            'image_file_id' => ['nullable', 'integer', Rule::exists('uploaded_files', 'id')
                ->where('business_project_id', $project->id)->where('kind', 'photo')->where('use_on_site', true)],
        ]);
        $section->update([
            'content' => SectionSchema::sanitize($section->type, $request->input('content')),
            'is_visible' => $request->boolean('is_visible'),
            'image_file_id' => $request->input('image_file_id') ?: null,
        ]);

        return $this->saved($request, $project, 'Section saved.', $section->id);
    }

    public function add(Request $request, BusinessProject $project)
    {
        $page = $project->pages()->where('page_key', 'home')->firstOrFail();
        $data = $request->validate(['type' => ['required', Rule::in(array_keys(SectionSchema::SECTIONS)),
            Rule::unique('website_sections', 'type')->where('website_page_id', $page->id)]]);
        $section = $page->sections()->create([
            'type' => $data['type'],
            'position' => (int) $page->sections()->max('position') + 1,
            'is_visible' => false, // Stays hidden until the owner has filled it in.
            'content' => SectionSchema::sanitize($data['type'], ['heading' => SectionSchema::SECTIONS[$data['type']]['label']]),
        ]);

        return $this->saved($request, $project, 'Section added. Fill it in, tick "Show on website" and save.', $section->id);
    }

    public function destroy(Request $request, BusinessProject $project, WebsiteSection $section)
    {
        $section->delete();

        return $this->saved($request, $project, 'Section removed.');
    }

    public function move(Request $request, BusinessProject $project, WebsiteSection $section)
    {
        $direction = $request->validate(['direction' => ['required', 'in:up,down']])['direction'];
        DB::transaction(function () use ($section, $direction) {
            $ordered = WebsiteSection::where('website_page_id', $section->website_page_id)
                ->orderBy('position')->orderBy('id')->lockForUpdate()->get()->all();
            $from = array_search($section->id, array_map(fn ($s) => $s->id, $ordered), true);
            $to = $from + ($direction === 'up' ? -1 : 1);
            if (isset($ordered[$to])) {
                [$ordered[$from], $ordered[$to]] = [$ordered[$to], $ordered[$from]];
            }
            foreach ($ordered as $i => $item) {
                $item->update(['position' => $i + 1]);
            }
        });

        return $this->saved($request, $project, 'Section moved.', $section->id);
    }

    public function regenerate(Request $request, BusinessProject $project, WebsiteSection $section, WebsiteService $websites)
    {
        $data = $request->validate(['guidance' => ['nullable', 'string', 'max:300']]);
        if (SectionSchema::SECTIONS[$section->type]['ai'] === []) {
            return back()->withErrors(['ai' => 'This section contains only your own facts, so AI does not rewrite it.']);
        }
        set_time_limit(300);
        try {
            $result = $websites->proposeSection($project, $section, $data['guidance'] ?? '');
        } catch (GeminiException $e) {
            return back()->withErrors(['ai' => $e->getMessage().' Your current section is unchanged.']);
        }

        return redirect()->route('editor.show', [$project, 'open' => $section->id])
            ->with('toast', 'New version ready. Review it, then accept or discard.')
            ->with('rejected', $result['rejected']);
    }

    public function decide(Request $request, BusinessProject $project, WebsiteVersion $version)
    {
        $decision = $request->validate(['decision' => ['required', 'in:accept,discard']])['decision'];
        abort_unless($version->type === 'section_proposal' && $version->status === 'proposed', 404);
        $section = $project->sections()->where('website_sections.id', $version->website_section_id)->firstOrFail();

        if ($decision === 'discard') {
            $version->update(['status' => 'discarded']);

            return redirect()->route('editor.show', [$project, 'open' => $section->id])->with('toast', 'New version discarded.');
        }
        // Do not overwrite edits made after the proposal was created. (== ignores JSON key order.)
        if ($section->content != $version->payload['base']) {
            $version->update(['status' => 'discarded']);

            return back()->withErrors(['ai' => 'The section changed after this version was made, so it was not applied. Regenerate again.']);
        }
        $section->update(['content' => $version->payload['content']]);
        $version->update(['status' => 'accepted']);

        return $this->saved($request, $project, 'New version applied.', $section->id);
    }

    private function saved(Request $request, BusinessProject $project, string $message, ?int $open = null)
    {
        $project->touchDraft();

        return redirect()->route('editor.show', array_filter(['project' => $project, 'open' => $open]))->with('toast', $message);
    }
}
