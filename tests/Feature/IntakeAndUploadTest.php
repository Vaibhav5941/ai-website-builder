<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\FeatureTestCase;

class IntakeAndUploadTest extends FeatureTestCase
{
    public function test_business_information_is_validated(): void
    {
        $this->actingAs(User::factory()->create())->post(route('projects.store'), [
            'category' => 'spaceship', 'email' => 'nope', 'website_url' => 'javascript:alert(1)',
            'social_links_text' => 'not-a-link',
        ])->assertSessionHasErrors(['name', 'city', 'category', 'email', 'website_url', 'social_links.0']);
    }

    public function test_draft_is_saved_and_owner_facts_are_confirmed(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post(route('projects.store'),
            ['name' => 'Sample', 'city' => 'Testpur', 'category' => 'salon', 'phone' => '90000 00001']);
        $project = $user->projects()->firstOrFail();

        $this->get(route('projects.edit', $project))->assertOk()->assertSee('Testpur');
        $this->assertDatabaseHas('extracted_facts', ['business_project_id' => $project->id, 'fact_key' => 'phone',
            'status' => 'confirmed', 'source_type' => 'user_form']);
    }

    public function test_formatting_only_edits_to_owner_details_are_saved(): void
    {
        $user = User::factory()->create();
        $details = ['name' => 'Sample', 'city' => 'Testpur', 'category' => 'other', 'description' => 'tea and snacks'];
        $this->actingAs($user)->post(route('projects.store'), $details);
        $project = $user->projects()->firstOrFail();
        $this->put(route('projects.update', $project), ['description' => 'Tea and snacks.'] + $details);

        $this->assertSame('Tea and snacks.', $project->facts()->where('fact_key', 'description')->value('value'));
    }

    public function test_disallowed_and_disguised_files_are_rejected(): void
    {
        $project = $this->project();
        $this->actingAs($project->user);
        foreach ([
            UploadedFile::fake()->createWithContent('shell.php', '<?php echo 1;'),
            UploadedFile::fake()->createWithContent('fake.pdf', '<?php echo 1;'),
            UploadedFile::fake()->createWithContent('fake.jpg', 'not an image'),
            UploadedFile::fake()->create('huge.pdf', 10241, 'application/pdf'),
        ] as $file) {
            $this->post(route('files.store', $project), ['kind' => 'document', 'file' => $file])->assertSessionHasErrors('file');
        }
        $this->assertSame(0, $project->files()->count());
    }

    public function test_csv_upload_uses_a_safe_random_name_and_private_storage(): void
    {
        $project = $this->project();
        $this->actingAs($project->user)->post(route('files.store', $project), [
            'kind' => 'price_list', 'file' => UploadedFile::fake()->createWithContent('my prices.csv', "item,price\nTea,20\n"),
        ])->assertSessionHasNoErrors();

        $file = $project->files()->firstOrFail();
        $this->assertStringStartsWith("projects/{$project->id}/", $file->disk_path);
        $this->assertStringNotContainsString('my prices', $file->disk_path);
        Storage::disk('local')->assertExists($file->disk_path);

        $this->actingAs(User::factory()->create())->get(route('files.show', [$project, $file]))->assertNotFound();
    }

    public function test_photo_is_reencoded(): void
    {
        $project = $this->project();
        $this->actingAs($project->user)->post(route('files.store', $project),
            ['kind' => 'photo', 'file' => UploadedFile::fake()->image('front.jpg', 3000, 100)])->assertSessionHasNoErrors();
        $file = $project->files()->firstOrFail();

        [$width] = getimagesizefromstring(Storage::disk('local')->get($file->disk_path));
        $this->assertSame(1920, $width);
    }
}
