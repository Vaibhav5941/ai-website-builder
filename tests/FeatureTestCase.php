<?php

namespace Tests;

use App\Models\BusinessProject;
use App\Services\FactService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Sleep;
use RuntimeException;

abstract class FeatureTestCase extends TestCase
{
    use RefreshDatabase;

    /** RefreshDatabase wipes tables, so refuse to run against anything but a test database. */
    protected function beforeRefreshingDatabase()
    {
        $database = (string) config('database.connections.'.config('database.default').'.database');
        if (! str_ends_with($database, '_test')) {
            throw new RuntimeException("Refusing to run tests against \"$database\". Run: php artisan config:clear");
        }
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        // Any HTTP call a test did not fake is an error: tests never reach real services.
        Http::preventStrayRequests();
        Storage::fake('local');
        Sleep::fake();
    }

    protected function configureGemini(): void
    {
        config(['services.gemini.key' => 'test-key-not-real', 'services.gemini.model' => 'gemini-test-model']);
    }

    protected function geminiReply(array $data): array
    {
        return ['candidates' => [['finishReason' => 'STOP', 'content' => ['parts' => [['text' => json_encode($data)]]]]]];
    }

    protected function fakeGemini(array $data): void
    {
        $this->configureGemini();
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response($this->geminiReply($data))]);
    }

    protected function project(): BusinessProject
    {
        return BusinessProject::factory()->create();
    }

    protected function addFact(BusinessProject $project, string $key, string $value, string $status = 'confirmed', ?string $label = null): \App\Models\ExtractedFact
    {
        $service = app(FactService::class);
        $fact = $service->create($project, $service->manualSource($project),
            ['fact_key' => $key, 'value' => $value, 'item_label' => $label], $status);
        $service->syncConflicts($project);

        return $fact;
    }

    protected function generatedProject(): BusinessProject
    {
        $project = $this->project();
        $this->addFact($project, 'phone', '9000000001');
        $this->addFact($project, 'service', 'Catering');
        $this->fakeGemini($this->copy());
        $this->actingAs($project->user)->post(route('generate.store', $project),
            ['theme_style' => 'classic', 'palette' => 'ember'])->assertRedirect(route('editor.show', $project));

        return $project->refresh();
    }

    protected function copy(): array
    {
        return [
            'hero' => ['headline' => 'Welcome to Sample Cafe', 'subheadline' => 'Visit us in Testpur.', 'cta_label' => 'Contact us'],
            'services' => ['heading' => 'From our kitchen', 'intro' => 'See what we do.', 'items' => [['name' => 'Catering', 'description' => 'Ask us about catering.']]],
            'meta' => ['title' => 'Sample Cafe in Testpur', 'description' => 'Contact Sample Cafe in Testpur.'],
        ];
    }
}
