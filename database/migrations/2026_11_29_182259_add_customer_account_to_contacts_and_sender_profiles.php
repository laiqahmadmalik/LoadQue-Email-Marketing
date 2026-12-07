<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contacts', function (Blueprint $table) {
            $table->foreignId('customer_account_id')
                ->nullable()
                ->after('id')
                ->constrained('customer_accounts')
                ->restrictOnDelete();

            // Allow public IDs to expand beyond six digits.
            $table->string('contact_id', 32)
                ->nullable()
                ->change();
        });

        Schema::table('sender_profiles', function (Blueprint $table) {
            $table->foreignId('customer_account_id')
                ->nullable()
                ->after('id')
                ->constrained('customer_accounts')
                ->restrictOnDelete();

            // Allow public IDs to expand beyond six digits.
            $table->string('sender_code', 32)
                ->change();
        });
    }

    public function down(): void
    {
        Schema::table('sender_profiles', function (Blueprint $table) {
            $table->dropForeign(['customer_account_id']);
            $table->dropColumn('customer_account_id');
        });

        Schema::table('contacts', function (Blueprint $table) {
            $table->dropForeign(['customer_account_id']);
            $table->dropColumn('customer_account_id');
        });

        // Public ID columns intentionally remain 32 characters
        // to avoid truncating IDs generated after this migration.
    }
};
