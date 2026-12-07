<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contact_tags', function (Blueprint $table) {
            $table->id();

            $table->string('tag_code', 32)->unique();

            $table->foreignId('customer_account_id')
                ->constrained('customer_accounts')
                ->restrictOnDelete();

            $table->string('name', 255);

            $table->timestamps();

            $table->softDeletes();

            // Allows a deleted tag name to be reused.
            $table->string('active_name')
                ->nullable()
                ->storedAs(
                    "CASE WHEN deleted_at IS NULL THEN name ELSE NULL END"
                );

            // Prevent duplicate active tag names within an account.
            $table->unique(
                ['customer_account_id', 'active_name'],
                'contact_tags_account_active_name_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contact_tags');
    }
};
