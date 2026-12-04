<?php

use App\Models\Property;
use App\Models\Room;
use App\Models\Unit;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leasable_owners', function (Blueprint $table) {
            $table->ulidMorphs('leasable');
            $table->foreignUlid('owner_id')->constrained('users')->cascadeOnDelete();
            $table->unique(['leasable_type', 'leasable_id', 'owner_id']);
        });

        foreach ([new Property, new Unit, new Room] as $asset) {
            if (! Schema::hasColumn($asset->getTable(), 'owner_id')) {
                continue;
            }

            DB::table($asset->getTable())->whereNotNull('owner_id')
                ->whereIn('owner_id', DB::table('users')->select('id'))
                ->select('id', 'owner_id')->chunkById(500, function ($rows) use ($asset) {
                    DB::table('leasable_owners')->insert($rows->map(fn ($row) => [
                        'leasable_type' => $asset->getMorphClass(),
                        'leasable_id' => $row->id,
                        'owner_id' => $row->owner_id,
                    ])->all());
                });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('leasable_owners');
    }
};
