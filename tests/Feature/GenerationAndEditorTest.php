<?php

namespace Tests\Feature;

use App\Models\AiGenerationLog;
use Illuminate\Support\Facades\Http;
use Tests\FeatureTestCase;

class GenerationAndEditorTest extends FeatureTestCase
{
    private function generate($project)
    {
        return $this->actingAs($project->user)->from(route('generate.create', $project))
            ->post(route('generate.store', $project), ['theme_style' => 'modern', 'palette' => 'ocean', 'replace' => 1]);
    }

    public function test_website_is_built_from_approved_facts_only(): void
    {
        $project = $this->project();
        $this->addFact($project, 'phone', '9000000001');
        $this->addFact($project, 'address', '5 Unapproved Lane', 'pending');
        $this->fakeGemini($this->copy());
        $this->generate($project)->assertSessionHasNoErrors();

        $types = $project->sections()->pluck('type')->all();
        $this->assertNotContains('testimonials', $types);
        $this->assertNotContains('hours', $types);
        $this->assertSame('', $project->sections()->where('type', 'contact')->first()->content['address']);
        Http::assertSent(fn ($r) => ! str_contains($r['contents'][0]['parts'][0]['text'], 'Unapproved'));
        $this->get(route('editor.show', $project))->assertOk();
        $this->get(route('preview.show', $project))->assertOk();
        $this->get(route('preview.frame', $project))->assertOk()->assertSee('9000000001')->assertDontSee('Unapproved');
        $this->get(route('dashboard'))->assertOk()->assertSee('Sample Cafe');
    }

    public function test_invented_claims_from_ai_are_discarded(): void
    {
        $project = $this->project();
        $copy = $this->copy();
        $copy['hero']['subheadline'] = 'The best cafe since 1990.';
        $this->fakeGemini($copy);
        $this->generate($project)->assertSessionHas('rejected');

        $this->assertSame('Visit Sample Cafe in Testpur.', $project->sections()->where('type', 'hero')->first()->content['subheadline']);
    }

    public function test_missing_key_is_reported_and_nothing_is_created(): void
    {
        $project = $this->project();
        $this->generate($project)->assertSessionHasErrors('ai');

        $this->assertSame(0, $project->pages()->count());
        Http::assertNothingSent();
    }

    public function test_quota_errors_are_retried_then_reported_and_keep_existing_content(): void
    {
        $project = $this->generatedProject();
        $before = $project->sections()->pluck('content', 'type')->all();
        Http::swap(new \Illuminate\Http\Client\Factory);
        Http::preventStrayRequests();
        Http::fake(['*' => Http::response(['error' => []], 429)]);
        $this->generate($project)->assertSessionHasErrors('ai');

        Http::assertSentCount(3);
        $this->assertEquals($before, $project->sections()->pluck('content', 'type')->all());
        $this->assertDatabaseHas('ai_generation_logs', ['error_code' => 'quota', 'status' => 'failed']);
    }

    public function test_invalid_json_is_handled(): void
    {
        $project = $this->project();
        $this->configureGemini();
        Http::fake(['*' => Http::response(['candidates' => [['finishReason' => 'STOP', 'content' => ['parts' => [['text' => 'not json {']]]]]])]);
        $this->generate($project)->assertSessionHasErrors('ai');

        $this->assertSame(0, $project->pages()->count());
        $this->assertSame('invalid_response', AiGenerationLog::latest('id')->value('error_code'));
    }

    public function test_wrong_json_shape_is_not_treated_as_success(): void
    {
        $project = $this->project();
        $this->fakeGemini(['unexpected' => true]);
        $this->generate($project)->assertSessionHasErrors('ai');

        $this->assertSame(0, $project->pages()->count());
    }

    public function test_editing_adding_moving_and_removing_sections(): void
    {
        $project = $this->generatedProject();
        $hero = $project->sections()->where('type', 'hero')->first();
        $this->put(route('sections.update', [$project, $hero]),
            ['is_visible' => 1, 'content' => ['headline' => '<script>alert(1)</script>', 'extra' => 'x']])->assertSessionHasNoErrors();

        $this->assertArrayNotHasKey('extra', $hero->refresh()->content);
        $this->get(route('preview.frame', $project))->assertDontSee('<script>alert(1)</script>', false)->assertSee('&lt;script&gt;', false);

        $this->post(route('sections.move', [$project, $hero]), ['direction' => 'down']);
        $this->assertSame(2, $hero->refresh()->position);
        $this->post(route('sections.store', $project), ['type' => 'testimonials'])->assertSessionHasNoErrors();
        $added = $project->sections()->where('type', 'testimonials')->first();
        $this->assertFalse($added->is_visible);
        $this->delete(route('sections.destroy', [$project, $added]));
        $this->assertModelMissing($added);
    }

    public function test_regeneration_changes_only_one_section_after_acceptance(): void
    {
        $project = $this->generatedProject();
        $hero = $project->sections()->where('type', 'hero')->first();
        $others = $project->sections()->where('type', '!=', 'hero')->pluck('content', 'type')->all();
        Http::swap(new \Illuminate\Http\Client\Factory);
        Http::preventStrayRequests();
        $this->fakeGemini(['hero' => ['headline' => 'Hello from Sample Cafe', 'subheadline' => 'See you in Testpur.', 'cta_label' => 'Say hello']]);

        $this->post(route('sections.regenerate', [$project, $hero]))->assertSessionHasNoErrors();
        $this->assertSame('Welcome to Sample Cafe', $hero->refresh()->content['headline']);
        $version = $project->versions()->where('type', 'section_proposal')->firstOrFail();
        $this->get(route('editor.show', $project))->assertSee('Hello from Sample Cafe');
        $this->post(route('versions.decide', [$project, $version]), ['decision' => 'accept']);

        $this->assertSame('Hello from Sample Cafe', $hero->refresh()->content['headline']);
        $this->assertEquals($others, $project->sections()->where('type', '!=', 'hero')->pluck('content', 'type')->all());
    }
}
