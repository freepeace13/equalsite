<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

function billingCleanupMigration(): object
{
    return require database_path('migrations/2027_01_01_000000_drop_billing_tables_and_plan_column.php');
}

test('a fresh install has no billing tables or plan column', function () {
    expect(Schema::hasTable('subscriptions'))->toBeFalse()
        ->and(Schema::hasTable('customers'))->toBeFalse()
        ->and(Schema::hasColumn('users', 'plan'))->toBeFalse();
});

test('upgrading drops the plan column and empty billing tables but keeps payment records', function () {
    foreach (['customers', 'transactions'] as $name) {
        Schema::create($name, function (Blueprint $table) {
            $table->id();
            $table->string('paddle_id');
        });
    }
    Schema::table('users', fn (Blueprint $table) => $table->string('plan')->default('free'));
    DB::table('transactions')->insert(['paddle_id' => 'txn_1']);

    billingCleanupMigration()->up();

    expect(Schema::hasTable('customers'))->toBeFalse()
        ->and(Schema::hasColumn('users', 'plan'))->toBeFalse()
        ->and(DB::table('transactions')->count())->toBe(1);
});
