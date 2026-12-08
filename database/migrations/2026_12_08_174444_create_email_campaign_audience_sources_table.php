<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('email_campaign_audience_sources', function (Blueprint $table) {
            $table->id();

            $table->foreignId('campaign_run_id')
                ->constrained('email_campaign_runs')
                ->cascadeOnDelete();

            $table->foreignId('contact_category_id')
                ->nullable()
                ->constrained('contact_categories')
                ->restrictOnDelete();

            $table->foreignId('contact_tag_id')
                ->nullable()
                ->constrained('contact_tags')
                ->restrictOnDelete();

            $table->timestamps();

            $table->unique(
                ['campaign_run_id', 'contact_category_id'],
                'campaign_audience_category_unique'
            );

            $table->unique(
                ['campaign_run_id', 'contact_tag_id'],
                'campaign_audience_tag_unique'
            );

            $table->index('contact_category_id');
            $table->index('contact_tag_id');
        });

        // Each row must reference exactly one audience source.
        DB::statement("
            ALTER TABLE email_campaign_audience_sources
            ADD CONSTRAINT campaign_audience_source_type_check
            CHECK (
                (contact_category_id IS NOT NULL AND contact_tag_id IS NULL)
                OR
                (contact_category_id IS NULL AND contact_tag_id IS NOT NULL)
            )
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('email_campaign_audience_sources');
    }
};
