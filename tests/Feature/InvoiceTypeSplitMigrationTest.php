<?php

namespace Tests\Feature;

use App\Models\{Invoice, LeaseCharge};
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB, Schema};
use Tests\TestCase;

class InvoiceTypeSplitMigrationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        foreach ([
            'invoices' => ['type', 'remarks', 'lease_id'], 'invoice_items' => ['invoice_id', 'lease_charge_id'],
            'lease_charges' => ['charge_type'], 'utilities' => ['invoice_item_id'], 'utility_allocations' => ['invoice_item_id'],
        ] as $table => $columns) {
            Schema::create($table, function (Blueprint $t) use ($columns) {
                $t->string('id')->primary();
                foreach ($columns as $column) $t->string($column)->nullable();
            });
        }
    }

    public function test_old_deposit_one_time_and_water_invoices_get_their_own_type(): void
    {
        DB::table('lease_charges')->insert([['id' => 'c-rent', 'charge_type' => 'recurring'],
            ['id' => 'c-dep', 'charge_type' => 'refundable'], ['id' => 'c-one', 'charge_type' => 'one_time']]);
        DB::table('invoices')->insert([
            ['id' => 'rent', 'type' => 'rent', 'remarks' => null, 'lease_id' => 'l'],
            ['id' => 'dep', 'type' => 'rent', 'remarks' => null, 'lease_id' => 'l'],
            ['id' => 'one', 'type' => 'rent', 'remarks' => null, 'lease_id' => 'l'],
            ['id' => 'water-remark', 'type' => 'manual', 'remarks' => 'Water charges for 2026-11', 'lease_id' => 'l'],
            ['id' => 'water-link', 'type' => 'manual', 'remarks' => 'Imported', 'lease_id' => 'l'],
            ['id' => 'water-split', 'type' => 'manual', 'remarks' => null, 'lease_id' => 'l'],
            ['id' => 'manual', 'type' => 'manual', 'remarks' => 'Key replacement', 'lease_id' => 'l'],
            ['id' => 'water-fix', 'type' => 'adjustment', 'remarks' => 'Water charges for 2026-11 (after checkout settlement)', 'lease_id' => 'l'],
        ]);
        DB::table('invoice_items')->insert([
            ['id' => 'i1', 'invoice_id' => 'rent', 'lease_charge_id' => 'c-rent'], ['id' => 'i2', 'invoice_id' => 'dep', 'lease_charge_id' => 'c-dep'],
            ['id' => 'i3', 'invoice_id' => 'one', 'lease_charge_id' => 'c-one'], ['id' => 'i4', 'invoice_id' => 'water-link', 'lease_charge_id' => null],
            ['id' => 'i5', 'invoice_id' => 'water-split', 'lease_charge_id' => null], ['id' => 'i6', 'invoice_id' => 'manual', 'lease_charge_id' => null],
        ]);
        DB::table('utilities')->insert(['id' => 'u', 'invoice_item_id' => 'i4']);
        DB::table('utility_allocations')->insert(['id' => 'a', 'invoice_item_id' => 'i5']);

        $migration = require database_path('migrations/2026_12_10_000002_split_invoice_types.php');
        $migration->up();
        $migration->up(); // running twice changes nothing more

        $this->assertSame([
            'dep' => 'deposit', 'manual' => 'manual', 'one' => 'one_time', 'rent' => 'rent', 'water-fix' => 'adjustment',
            'water-link' => 'water', 'water-remark' => 'water', 'water-split' => 'water',
        ], DB::table('invoices')->orderBy('id')->pluck('type', 'id')->all());

        $migration->down();
        $this->assertSame(['adjustment', 'manual', 'rent'], DB::table('invoices')->distinct()->orderBy('type')->pluck('type')->all());
    }

    public function test_new_lease_charge_invoices_get_the_matching_type(): void
    {
        $this->assertSame('deposit', Invoice::typeForLeaseCharge(new LeaseCharge(['charge_type' => LeaseCharge::TYPE_REFUNDABLE])));
        $this->assertSame('one_time', Invoice::typeForLeaseCharge(new LeaseCharge(['charge_type' => LeaseCharge::TYPE_ONE_TIME])));
        $this->assertSame('rent', Invoice::typeForLeaseCharge(new LeaseCharge(['charge_type' => LeaseCharge::TYPE_RECURRING])));
    }
}
