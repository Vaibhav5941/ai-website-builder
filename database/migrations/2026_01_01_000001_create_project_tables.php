<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('business_projects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 150);
            $table->string('slug', 190)->nullable()->unique();
            $table->string('status', 20)->default('draft');
            $table->string('theme_style', 20)->default('modern');
            $table->string('palette', 20)->default('forest');
            // No foreign key: website_versions is created later and belongs to this table.
            $table->unsignedBigInteger('published_version_id')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamp('draft_updated_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'status']);
        });

        Schema::create('business_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_project_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('city', 100);
            $table->string('category', 30)->default('other');
            $table->text('description')->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('email', 150)->nullable();
            $table->string('address', 300)->nullable();
            $table->string('website_url', 500)->nullable();
            $table->string('google_listing_url', 500)->nullable();
            $table->json('social_links')->nullable();
            $table->timestamps();
        });

        Schema::create('uploaded_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_project_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 20);
            $table->string('original_name', 200);
            $table->string('disk_path', 255)->unique();
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('size');
            $table->string('status', 20)->default('uploaded');
            $table->string('status_message', 500)->nullable();
            $table->boolean('use_on_site')->default(false);
            $table->string('alt_text', 200)->nullable();
            $table->timestamps();
            $table->index(['business_project_id', 'kind']);
        });

        Schema::create('business_sources', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('uploaded_file_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('type', 30);
            $table->string('url', 500)->nullable();
            $table->string('label', 500);
            $table->string('status', 20)->default('pending');
            $table->string('status_message', 500)->nullable();
            $table->string('match_status', 20)->default('matched');
            $table->json('identity')->nullable();
            $table->json('match_details')->nullable();
            $table->mediumText('content')->nullable();
            $table->timestamp('fetched_at')->nullable();
            $table->timestamps();
            $table->index(['business_project_id', 'type']);
        });

        Schema::create('extracted_facts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('business_source_id')->constrained()->cascadeOnDelete();
            $table->string('fact_key', 30);
            $table->string('item_label', 150)->nullable();
            $table->text('value');
            $table->string('group_key', 80);
            $table->string('source_type', 30);
            $table->string('source_ref', 500);
            $table->string('confidence', 10);
            $table->string('status', 20)->default('pending');
            $table->string('evidence', 500)->nullable();
            $table->timestamp('extracted_at');
            $table->timestamps();
            $table->index(['business_project_id', 'group_key'], 'facts_project_group_index');
            $table->index(['business_project_id', 'status'], 'facts_project_status_index');
        });

        Schema::create('fact_conflicts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_project_id')->constrained()->cascadeOnDelete();
            $table->string('group_key', 80);
            $table->string('fact_key', 30);
            $table->string('item_label', 150)->nullable();
            $table->string('status', 20)->default('open');
            $table->foreignId('resolved_fact_id')->nullable()->constrained('extracted_facts')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
            $table->unique(['business_project_id', 'group_key'], 'conflicts_project_group_unique');
        });

        Schema::create('website_pages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_project_id')->constrained()->cascadeOnDelete();
            $table->string('page_key', 30)->default('home');
            $table->string('title', 150);
            $table->string('meta_description', 300)->nullable();
            $table->timestamps();
            $table->unique(['business_project_id', 'page_key'], 'pages_project_key_unique');
        });

        Schema::create('website_sections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('website_page_id')->constrained()->cascadeOnDelete();
            $table->string('type', 30);
            $table->unsignedSmallInteger('position');
            $table->boolean('is_visible')->default(true);
            $table->json('content');
            $table->foreignId('image_file_id')->nullable()->constrained('uploaded_files')->nullOnDelete();
            $table->timestamps();
            $table->unique(['website_page_id', 'type'], 'sections_page_type_unique');
            $table->index(['website_page_id', 'position'], 'sections_page_position_index');
        });

        Schema::create('website_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('website_section_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('type', 30);
            $table->string('status', 20)->default('saved');
            $table->json('payload');
            $table->timestamps();
            $table->index(['business_project_id', 'type', 'status'], 'versions_project_type_status_index');
        });

        Schema::create('publication_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('website_version_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('action', 20);
            $table->string('slug', 190);
            $table->timestamps();
        });

        Schema::create('ai_generation_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('business_project_id')->nullable()->constrained()->nullOnDelete();
            $table->string('operation', 40);
            $table->string('model', 80);
            $table->string('status', 20);
            $table->string('error_code', 40)->nullable();
            $table->unsignedInteger('duration_ms')->default(0);
            $table->unsignedInteger('prompt_tokens')->nullable();
            $table->unsignedInteger('output_tokens')->nullable();
            $table->timestamps();
            $table->index(['business_project_id', 'created_at'], 'ai_logs_project_created_index');
        });
    }

    public function down(): void
    {
        foreach (['ai_generation_logs', 'publication_records', 'website_versions', 'website_sections', 'website_pages',
            'fact_conflicts', 'extracted_facts', 'business_sources', 'uploaded_files', 'business_profiles', 'business_projects'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
