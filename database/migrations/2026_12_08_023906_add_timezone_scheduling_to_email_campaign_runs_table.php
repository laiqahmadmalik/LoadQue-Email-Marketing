<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('email_campaign_runs', function (Blueprint $table) {
            // Scheduled execution time stored in UTC
            $table->timestamp('scheduled_at')->nullable();

            // Original local date and time selected by the customer
            $table->dateTime('scheduled_local_at')->nullable();

            // IANA timezone identifier, e.g. America/St_Johns
            $table->string('timezone', 64)->nullable();

            // Efficient lookup of scheduled runs
            $table->index(
                ['status', 'scheduled_at'],
                'campaign_runs_scheduled_index'
            );
        });
    }

    public function down(): void
    {
        Schema::table('email_campaign_runs', function (Blueprint $table) {
            $table->dropIndex('campaign_runs_scheduled_index');

            $table->dropColumn([
                'scheduled_at',
                'scheduled_local_at',
                'timezone',
            ]);
        });
    }
};
