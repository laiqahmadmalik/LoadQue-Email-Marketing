<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('email_campaigns', function (Blueprint $table) {
            $table->id();

            // Company account that owns this campaign
            $table->foreignId('customer_account_id')
                ->constrained('customer_accounts')
                ->restrictOnDelete();

            // User who created the campaign
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('name');
            $table->string('subject')->nullable();
            $table->string('preview_text')->nullable();

            // Email content
            $table->longText('content_html')->nullable();
            $table->longText('content_text')->nullable();

            // Campaign lifecycle
            $table->string('status', 20)->default('draft');

            // Used when campaign scheduling is implemented
            $table->timestamp('scheduled_at')->nullable();

            $table->timestamps();

            $table->index(['customer_account_id', 'status']);
            $table->index('scheduled_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('email_campaigns');
    }
};
