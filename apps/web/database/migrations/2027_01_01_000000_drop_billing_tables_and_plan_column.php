<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Cleans up databases created before billing was removed. A no-op on fresh
 * installs, which never had these tables.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        foreach (['subscription_items', 'transactions', 'subscriptions', 'customers'] as $table) {
            // Payment records may have to be kept for accounting, so a table
            // that holds any is left for the operator to export and drop.
            if (Schema::hasTable($table) && DB::table($table)->doesntExist()) {
                Schema::drop($table);
            }
        }

        if (Schema::hasColumn('users', 'plan')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('plan');
            });
        }
    }

    /**
     * Billing no longer exists in the application, so there is nothing to restore.
     */
    public function down(): void
    {
        //
    }
};
