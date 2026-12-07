<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contact_categories', function (Blueprint $table) {
            $table->id();

            $table->string('category_code', 32)->unique();

            $table->foreignId('customer_account_id')
                ->constrained('customer_accounts')
                ->restrictOnDelete();

            $table->string('name');
            $table->text('description')->nullable();

            $table->timestamps();
            $table->softDeletes();

            // Allow category names to be reused after soft deletion.
            $table->string('active_name')
                ->nullable()
                ->storedAs("CASE WHEN deleted_at IS NULL THEN name ELSE NULL END");

            $table->unique(
                ['customer_account_id', 'active_name'],
                'contact_categories_account_active_name_unique'
            );

            $table->index('customer_account_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contact_categories');
    }
};
