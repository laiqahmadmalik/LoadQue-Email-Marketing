<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sender_profiles', function (Blueprint $table) {
            $table->id();

            // Public sender profile ID
            $table->string('sender_code', 9)->unique();

            // One sender profile per internal user
            $table->foreignId('user_id')
                ->unique()
                ->constrained('users')
                ->cascadeOnDelete();

            // Sender identity
            $table->string('sender_name');
            $table->string('from_email')->unique();
            $table->string('reply_to_email');

            // Reply-To verification
            $table->timestamp('reply_to_verified_at')->nullable();

            // Profile status
            $table->boolean('is_active')->default(true);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sender_profiles');
    }
};
