<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('email_campaign_recipients', function (Blueprint $table) {
            $table->id();

            // Campaign execution
            $table->foreignId('campaign_run_id')
                ->constrained('email_campaign_runs')
                ->restrictOnDelete();

            // Original contact reference; preserve history if contact is deleted
            $table->foreignId('contact_id')
                ->nullable()
                ->constrained('contacts')
                ->nullOnDelete();

            // Recipient snapshots
            $table->string('contact_public_id', 50)->nullable();
            $table->string('recipient_name')->nullable();
            $table->string('recipient_email');

            // Original frozen recipient order
            $table->unsignedInteger('sequence_number');

            // Sending and delivery status
            $table->string('status', 30)->default('queued');

            $table->timestamp('sent_at')->nullable();
            $table->timestamp('delivered_at')->nullable();

            // Amazon SES tracking
            $table->string('ses_message_id')->nullable();

            $table->string('bounce_type', 30)->nullable();
            $table->text('bounce_reason')->nullable();

            // Engagement counters
            $table->unsignedInteger('open_count')->default(0);
            $table->unsignedInteger('click_count')->default(0);

            $table->timestamps();

            // One contact can appear only once in a campaign run
            $table->unique(
                ['campaign_run_id', 'contact_id'],
                'campaign_run_contact_unique'
            );

            // Preserve the original recipient sequence
            $table->unique(
                ['campaign_run_id', 'sequence_number'],
                'campaign_run_sequence_unique'
            );

            // Efficient recipient history lookup
            $table->index(
                ['campaign_run_id', 'status'],
                'campaign_recipients_status_index'
            );

            // Prevent the same email address appearing twice in one campaign run
            $table->unique(
                ['campaign_run_id', 'recipient_email'],
                'campaign_run_email_unique'
            );

            // SES event lookup
            $table->index(
                'ses_message_id',
                'campaign_recipients_ses_message_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('email_campaign_recipients');
    }
};
