<?php

use App\Models\CustomerAccount;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
            // Create the original LOADQUE company account.
            $account = CustomerAccount::create([
                'account_name' => 'LOADQUE',
                'account_type' => 'company',
                'owner_user_id' => null,
                'status' => 'active',
                'timezone' => 'America/Toronto',
            ]);

            // Assign the original account owner.
            $account->update([
                'owner_user_id' => 2,
            ]);

            // Assign existing users to the LOADQUE account.
            DB::table('users')->where('id', 2)->update([
                'customer_account_id' => $account->id,
                'platform_role' => 'super_admin',
                'customer_role' => 'owner',
            ]);

            DB::table('users')->where('id', 1)->update([
                'customer_account_id' => $account->id,
                'platform_role' => 'customer',
                'customer_role' => 'employee',
            ]);

            // Assign ALL contacts, including soft-deleted contacts.
            DB::table('contacts')->update([
                'customer_account_id' => $account->id,
            ]);

            // Assign existing sender profiles to LOADQUE.
            DB::table('sender_profiles')->update([
                'customer_account_id' => $account->id,
            ]);
        });
    }

    public function down(): void
    {
        // Intentionally do not delete the account or unassign
        // existing customer data during rollback.
    }
};
