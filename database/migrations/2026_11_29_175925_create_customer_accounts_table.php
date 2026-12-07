<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_accounts', function (Blueprint $table) {
            $table->id();

            $table->string('customer_code', 32)->unique();

            $table->string('account_name');

            $table->enum('account_type', [
                'individual',
                'company',
            ]);

            // Will be connected to the users table
            // after the user account migration is planned.
            $table->unsignedBigInteger('owner_user_id')->nullable();

            $table->string('status', 20)->default('active');

            $table->string('timezone', 100)->default('UTC');

            $table->timestamps();

            $table->index('account_type');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_accounts');
    }
};
