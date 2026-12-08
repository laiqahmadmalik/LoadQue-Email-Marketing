<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('email_campaign_audience_contacts', function (Blueprint $table) {
            $table->id();

            $table->foreignId('campaign_run_id')
                ->constrained('email_campaign_runs')
                ->cascadeOnDelete();

            $table->foreignId('contact_id')
                ->constrained('contacts')
                ->cascadeOnDelete();

            $table->string('action', 10);

            $table->timestamps();

            $table->unique(
                ['campaign_run_id', 'contact_id'],
                'campaign_audience_contact_unique'
            );

            $table->index(
                ['campaign_run_id', 'action'],
                'campaign_audience_action_index'
            );
        });

        // Allow only include or exclude actions.
        DB::statement("
            ALTER TABLE email_campaign_audience_contacts
            ADD CONSTRAINT campaign_audience_contact_action_check
            CHECK (action IN ('include', 'exclude'))
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('email_campaign_audience_contacts');
    }
};
