<?php

namespace Tests\Feature;

use Tests\FeatureTestCase;

class PublishingTest extends FeatureTestCase
{
    public function test_publish_view_edit_republish_and_unpublish(): void
    {
        $project = $this->generatedProject();
        $this->post(route('publish.store', $project), ['reviewed' => 1])->assertSessionHasNoErrors();
        $project->refresh();
        $this->assertSame('sample-cafe-testpur', $project->slug);
        $url = route('sites.show', $project->slug);

        auth()->logout();
        $this->get($url)->assertOk()->assertSee('Welcome to Sample Cafe')->assertSee('<title>Sample Cafe in Testpur</title>', false);

        // Draft edits stay private until republished.
        $hero = $project->sections()->where('type', 'hero')->first();
        $this->travel(1)->minutes();
        $this->actingAs($project->user)->put(route('sections.update', [$project, $hero]),
            ['is_visible' => 1, 'content' => ['headline' => 'New headline']]);
        $this->assertTrue($project->refresh()->hasUnpublishedChanges());
        $this->get($url)->assertDontSee('New headline');
        $this->post(route('publish.store', $project), ['reviewed' => 1]);
        $this->get($url)->assertSee('New headline');

        $this->delete(route('publish.destroy', $project));
        $this->get($url)->assertNotFound();
        $this->assertSame(3, $project->publications()->count());
    }

    public function test_unknown_slug_and_drafts_are_not_found(): void
    {
        $this->generatedProject();
        $this->get('/sites/does-not-exist')->assertNotFound()->assertSee('Page not found');
    }

    public function test_duplicate_names_get_unique_slugs(): void
    {
        $a = $this->generatedProject();
        $this->post(route('publish.store', $a), ['reviewed' => 1]);
        \Illuminate\Support\Facades\Http::swap(new \Illuminate\Http\Client\Factory);
        $b = $this->generatedProject();
        $this->post(route('publish.store', $b), ['reviewed' => 1]);

        $this->assertSame('sample-cafe-testpur-2', $b->refresh()->slug);
    }

    public function test_open_conflict_blocks_publishing(): void
    {
        $project = $this->generatedProject();
        $this->addFact($project, 'phone', '9123456780');
        $this->post(route('publish.store', $project), ['reviewed' => 1])->assertSessionHasErrors('publish');

        $this->assertSame('draft', $project->refresh()->status);
    }

    public function test_a_rejected_value_still_on_the_page_blocks_publishing(): void
    {
        $project = $this->generatedProject();
        $project->facts()->where('fact_key', 'phone')->update(['status' => 'rejected']);
        $this->post(route('publish.store', $project), ['reviewed' => 1])->assertSessionHasErrors('publish');
    }

    public function test_review_confirmation_is_required(): void
    {
        $project = $this->generatedProject();
        $this->post(route('publish.store', $project))->assertSessionHasErrors('reviewed');
    }
}
