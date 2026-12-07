
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreign('customer_account_id')
                ->references('id')
                ->on('customer_accounts')
                ->restrictOnDelete();
        });

        Schema::table('customer_accounts', function (Blueprint $table) {
            $table->foreign('owner_user_id')
                ->references('id')
                ->on('users')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('customer_accounts', function (Blueprint $table) {
            $table->dropForeign(['owner_user_id']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['customer_account_id']);
        });
    }
};
