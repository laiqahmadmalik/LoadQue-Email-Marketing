
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedBigInteger('customer_account_id')
                ->nullable()
                ->after('id');

            $table->string('platform_role', 30)
                ->default('customer')
                ->after('role');

            $table->string('customer_role', 30)
                ->nullable()
                ->after('platform_role');

            $table->index('customer_account_id');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['customer_account_id']);

            $table->dropColumn([
                'customer_account_id',
                'platform_role',
                'customer_role',
            ]);
        });
    }
};
