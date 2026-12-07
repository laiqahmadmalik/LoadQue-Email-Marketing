<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contact_category_assignments', function (Blueprint $table) {
            $table->id();

            $table->foreignId('contact_category_id')
                ->constrained('contact_categories')
                ->cascadeOnDelete();

            $table->foreignId('contact_id')
                ->constrained('contacts')
                ->cascadeOnDelete();

            $table->timestamp('created_at')->useCurrent();

            // Prevent assigning the same category twice to one contact.
            $table->unique(
                ['contact_category_id', 'contact_id'],
                'contact_category_assignment_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contact_category_assignments');
    }
};
