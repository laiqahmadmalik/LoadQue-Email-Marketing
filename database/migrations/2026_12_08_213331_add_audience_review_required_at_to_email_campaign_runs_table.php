<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('email_campaign_runs', function (Blueprint $table) {
            $table->timestamp('audience_review_required_at')
                ->nullable()
                ->after('recipients_frozen_at');
        });
    }

    public function down(): void
    {
        Schema::table('email_campaign_runs', function (Blueprint $table) {
            $table->dropColumn('audience_review_required_at');
        });
    }
};
