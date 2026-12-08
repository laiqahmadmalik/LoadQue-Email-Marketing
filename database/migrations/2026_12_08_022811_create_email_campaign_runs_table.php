<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('email_campaign_runs', function (Blueprint $table) {
            $table->id();

            // Campaign being executed
            $table->foreignId('email_campaign_id')
                ->constrained('email_campaigns')
                ->restrictOnDelete();

            // Execution sequence for this campaign
            $table->unsignedInteger('run_number');

            // Campaign execution lifecycle
            $table->string('status', 30)->default('queued');

            // Frozen recipient list creation
            $table->timestamp('recipients_frozen_at')->nullable();

            // Execution timestamps
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();

            // First actual sending date for retention policy
            $table->timestamp('first_sent_at')->nullable();

            // Retention deadline
            $table->timestamp('retention_expires_at')->nullable();

            // Pause tracking
            $table->timestamp('paused_at')->nullable();

            $table->timestamps();

            // A campaign cannot have duplicate run numbers
            $table->unique(
                ['email_campaign_id', 'run_number'],
                'campaign_run_number_unique'
            );

            // Efficient campaign history lookup
            $table->index(
                ['email_campaign_id', 'created_at'],
                'campaign_runs_history_index'
            );

            // Efficient scheduled and queued run lookup
            $table->index(
                ['status', 'created_at'],
                'campaign_runs_status_index'
            );

            // Retention cleanup lookup
            $table->index(
                'retention_expires_at',
                'campaign_runs_retention_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('email_campaign_runs');
    }
};
