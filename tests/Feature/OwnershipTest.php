<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\FeatureTestCase;

class OwnershipTest extends FeatureTestCase
{
    public function test_another_user_gets_not_found_everywhere(): void
    {
        $project = $this->generatedProject();
        $section = $project->sections()->first();
        $this->actingAs(User::factory()->create());

        foreach (['projects.edit', 'files.index', 'research.index', 'facts.index', 'generate.create', 'editor.show', 'preview.show', 'preview.frame'] as $name) {
            $this->get(route($name, $project))->assertNotFound();
        }
        $this->put(route('sections.update', [$project, $section]), ['content' => ['headline' => 'x']])->assertNotFound();
        $this->post(route('publish.store', $project), ['reviewed' => 1])->assertNotFound();
        $this->delete(route('projects.destroy', $project))->assertNotFound();
        $this->assertModelExists($project);
    }

    public function test_child_ids_must_belong_to_the_project_in_the_url(): void
    {
        $theirs = $this->generatedProject();
        $fact = $theirs->facts()->first();
        $mine = $this->project();
        $this->actingAs($mine->user);

        $this->patch(route('facts.update', [$mine, $fact]), ['status' => 'rejected'])->assertNotFound();
        $this->put(route('sections.update', [$mine, $theirs->sections()->first()]), ['content' => ['headline' => 'x']])->assertNotFound();
        $this->post(route('facts.bulk', $mine), ['ids' => [$fact->id], 'status' => 'rejected']);
        $this->assertSame('confirmed', $fact->refresh()->status);
    }

    public function test_owner_id_from_the_browser_is_ignored(): void
    {
        $me = User::factory()->create();
        $other = User::factory()->create();
        $this->actingAs($me)->post(route('projects.store'), ['name' => 'Sample', 'city' => 'Testpur',
            'category' => 'other', 'user_id' => $other->id, 'status' => 'published'])->assertSessionHasNoErrors();

        $project = $me->projects()->firstOrFail();
        $this->assertSame('draft', $project->status);
        $this->assertSame(0, $other->projects()->count());
    }
}
