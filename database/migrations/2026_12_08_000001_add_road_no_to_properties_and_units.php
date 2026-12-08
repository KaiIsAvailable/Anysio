<?php

use App\Services\LeasableDisplayService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB, Schema};

/**
 * Road (Jalan) number read from the address, kept on the row so lists can show it
 * and searches can match it. units.road_no falls back to the property's number when
 * the unit has no address of its own. Rooms use their unit's number.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['properties', 'units'] as $table) {
            if (!Schema::hasColumn($table, 'road_no')) {
                Schema::table($table, function (Blueprint $table) {
                    $table->string('road_no', 20)->nullable()->after('address')->index();
                });
            }
        }

        DB::table('properties')->select(['id', 'address'])->orderBy('id')->chunk(500, function ($properties) {
            foreach ($properties as $property) {
                DB::table('properties')->where('id', $property->id)
                    ->update(['road_no' => LeasableDisplayService::roadNumber($property->address)]);
            }
        });

        DB::table('units')->leftJoin('properties', 'properties.id', '=', 'units.property_id')
            ->select(['units.id', 'units.address', 'properties.road_no as property_road_no'])
            ->orderBy('units.id')->chunk(500, function ($units) {
                foreach ($units as $unit) {
                    $own = filled($unit->address) ? LeasableDisplayService::roadNumber($unit->address) : null;
                    DB::table('units')->where('id', $unit->id)
                        ->update(['road_no' => filled($unit->address) ? $own : $unit->property_road_no]);
                }
            });
    }

    public function down(): void
    {
        foreach (['properties', 'units'] as $table) {
            if (Schema::hasColumn($table, 'road_no')) {
                Schema::table($table, function (Blueprint $table) {
                    $table->dropIndex(['road_no']);
                    $table->dropColumn('road_no');
                });
            }
        }
    }
};
