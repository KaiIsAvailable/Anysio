<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * One-time fix for old invoices, so they match the types new invoices now get:
 * - a lease deposit invoice was saved as "rent"   -> "deposit"
 * - a lease one-time charge invoice was "rent"     -> "one_time"
 * - a water bill was saved as "manual"             -> "water"
 * Only the type label changes; amounts, payments and status are untouched.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['refundable' => 'deposit', 'one_time' => 'one_time'] as $chargeType => $invoiceType) {
            DB::table('invoices')->where('type', 'rent')
                ->whereExists(fn ($query) => $query->selectRaw('1')->from('invoice_items')
                    ->join('lease_charges', 'lease_charges.id', '=', 'invoice_items.lease_charge_id')
                    ->whereColumn('invoice_items.invoice_id', 'invoices.id')
                    ->where('lease_charges.charge_type', $chargeType))
                ->update(['type' => $invoiceType]);
        }

        DB::table('invoices')->where('type', 'manual')
            ->where(fn ($query) => $query->where('remarks', 'like', 'Water charges for %')
                ->orWhereExists(fn ($query) => $query->selectRaw('1')->from('invoice_items')
                    ->join('utilities', 'utilities.invoice_item_id', '=', 'invoice_items.id')
                    ->whereColumn('invoice_items.invoice_id', 'invoices.id'))
                ->orWhereExists(fn ($query) => $query->selectRaw('1')->from('invoice_items')
                    ->join('utility_allocations', 'utility_allocations.invoice_item_id', '=', 'invoice_items.id')
                    ->whereColumn('invoice_items.invoice_id', 'invoices.id')))
            ->update(['type' => 'water']);
    }

    public function down(): void
    {
        DB::table('invoices')->whereIn('type', ['deposit', 'one_time'])->whereNotNull('lease_id')
            ->whereExists(fn ($query) => $query->selectRaw('1')->from('invoice_items')
                ->whereColumn('invoice_items.invoice_id', 'invoices.id')->whereNotNull('invoice_items.lease_charge_id'))
            ->update(['type' => 'rent']);
        DB::table('invoices')->where('type', 'water')->update(['type' => 'manual']);
    }
};
