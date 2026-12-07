<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contact_tag_assignments', function (Blueprint $table) {
            $table->id();

            $table->foreignId('contact_tag_id')
                ->constrained('contact_tags')
                ->cascadeOnDelete();

            $table->foreignId('contact_id')
                ->constrained('contacts')
                ->cascadeOnDelete();

            $table->timestamp('created_at')->useCurrent();

            // Prevent assigning the same tag twice to one contact.
            $table->unique(
                ['contact_tag_id', 'contact_id'],
                'contact_tag_assignment_unique'
            );

            // Supports finding all tags assigned to a contact.
            $table->index(
                ['contact_id', 'contact_tag_id'],
                'contact_tag_assignment_contact_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contact_tag_assignments');
    }
};
