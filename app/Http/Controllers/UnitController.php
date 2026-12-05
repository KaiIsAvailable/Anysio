<?php

namespace App\Http\Controllers;

use App\Services\UtilitySetupService;

use Illuminate\Http\Request;
use App\Models\Unit;
use App\Models\RoomAsset;
use App\Models\Asset;
use App\Models\Room;
use App\Models\Property;
use App\Models\Owners;
use App\Models\User;
use App\Traits\RoleBasedDataTrait;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\{DB, Gate, Auth};
use Illuminate\Validation\Rule;

class UnitController extends Controller
{
    use RoleBasedDataTrait;

    /** Assets are kept per owner; only this account's owners' assets are offered. */
    private function assetLibrary($owners)
    {
        return Asset::select('id', 'name', 'user_id', 'status')->whereIn('user_id', $owners->modelKeys())->get();
    }

    private function manageableProperties()
    {
        $manager = get_effective_user();
        return $manager ? Property::forManagement($manager) : Property::whereRaw('1 = 0');
    }
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(Request $request)
    {
        if (Gate::denies('super-admin') && Gate::denies('unit.create')) {
            return view('errors.403');
        }

        // 1. 获取选中的 Property
        // Only properties this account manages can receive a unit.
        $selectedPropertyId = $request->query('property_id');
        $targetProperty = null;
        if ($selectedPropertyId) {
            $targetProperty = $this->manageableProperties()->with('owner')->find($selectedPropertyId);
            if (!$targetProperty) return view('errors.403');
        }
        $properties = $targetProperty ? collect([$targetProperty]) : $this->manageableProperties()->orderBy('name')->get();

        // 2. 确定 targetOwner (增加 Property 继承逻辑)
        $selectedOwnerId = $request->query('owner_id');
        $owners = $this->getAuthorizedOwners();

        if ($selectedOwnerId) {
            $targetOwner = $owners->firstWhere('id', $selectedOwnerId);
            if (!$targetOwner) return view('errors.403');
        } elseif ($targetProperty && $targetProperty->owner_id) {
            $targetOwner = $targetProperty->owner;
        } else {
            $targetOwner = null;
        }

        // 3. 其他数据加载
        $assetLibrary = $this->assetLibrary($owners);

        return view('adminSide.rooms.unit.create', compact(
            'properties',
            'owners',
            'targetProperty',
            'assetLibrary',
            'targetOwner'
        ));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        if (Gate::denies('super-admin') && Gate::denies('unit.create')) {
            return redirect()->back()->with('error', 'You have no permission.');
        }

        if ($request->has('water_meter') && !UtilitySetupService::canManageWaterMeters()) {
            return redirect()->back()->with('error', 'You have no permission.');
        }
        $waterMeter = $request->validate(['water_meter' => ['sometimes', 'array']])['water_meter'] ?? null;
        if ($waterMeter !== null) app(UtilitySetupService::class)->validateWaterMeter($waterMeter);

        $effectiveUser = get_effective_user();
        $effectiveUserId = $effectiveUser ? $effectiveUser->id : Auth::id();

        // 1. 验证数据 (建议根据你的需求完善验证规则)
        $validated = $request->validate([
            ...Unit::ADDRESS_RULES,
            // --- Unit 验证 ---
            'property_id' => 'required',
            'owner_id' => ['nullable', 'string', 'exists:users,id'],
            'unit_no' => [
                'required',
                'string',
                // 核心逻辑：在 properties 关联下，unit_no 必须唯一
                Rule::unique('units')->where(fn($query) => $query->where('property_id', $request->property_id))
            ],
            'type'      => 'nullable|string|max:255',
            'floor' => ['nullable', new \App\Rules\UnitFloor],
            'has_rooms' => 'required|boolean',
            'total_rooms' => 'nullable|integer|min:0',

            // --- Rooms 数组验证 ---
            'rooms' => 'required_if:has_rooms,1|array',
            // 验证数组里的每一个 room_no
            'rooms.*.room_no' => [
                'required_if:has_rooms,1',
                'distinct', // 确保这次提交的数组里，room_no 没有重复的（比如两个 A-01）
            ],
            'rooms.*.room_type' => 'required_if:has_rooms,1',

            // --- Assets 验证 ---
            'unit_assets.*.qty' => 'integer|min:0',
            'rooms.*.assets.*.qty' => 'integer|min:0',
        ], [
            // 自定义错误信息
            'unit_no.unique' => 'This unit number already exists in this property.',
            'rooms.*.room_no.distinct' => 'You have duplicate room numbers in your list.',
            'rooms.*.room_no.required_if' => 'Each room must have a room number.',
        ]);

        if (! $this->manageableProperties()->whereKey($request->property_id)->exists()) {
            return back()->with('error', 'You have no permission.');
        }

        // The owner and every chosen asset must belong to this account.
        $ownerIds = $this->getAuthorizedOwners()->modelKeys();
        $assetIds = collect($request->input('unit_assets', []))
            ->merge(collect($request->input('rooms', []))->flatMap(fn ($room) => $room['assets'] ?? []))
            ->filter(fn ($asset) => ($asset['qty'] ?? 0) > 0)->pluck('id')->filter()->unique();
        if (($request->filled('owner_id') && ! in_array($request->owner_id, $ownerIds, true))
            || ($assetIds->isNotEmpty() && Asset::whereKey($assetIds)->whereIn('user_id', $ownerIds)->count() !== $assetIds->count())) {
            return back()->with('error', 'You have no permission.');
        }

        $coOwners = $this->validateCoOwners($request, $request->input('owner_id'));
        if ($coOwners && ! in_array($request->owner_id, $ownerIds, true)) {
            return back()->with('error', 'You have no permission.');
        }

        try {
            DB::beginTransaction();

            // --- 步骤 1: 存储 Unit Table ---
            $unit = new Unit();
            $unit->id = (string) Str::ulid();
            $unit->property_id = $request->property_id;
            $unit->owner_id = $request->owner_id;
            $unit->unit_no = $request->unit_no;
            $unit->type = $request->type;
            $unit->block = $request->block;
            $unit->floor = $request->floor;
            $unit->sqft = $request->sqft;
            $unit->electricity_acc_no = $request->electricity_acc_no;
            $unit->water_acc_no = $request->water_acc_no;
            $unit->status = $request->status;
            $unit->has_rooms = $request->has_rooms;
            $unit->total_rooms = $request->has_rooms ? count($request->rooms) : 0;
            $unit->created_by = $effectiveUserId;
            $unit->fill(array_intersect_key($validated, Unit::ADDRESS_RULES));
            $unit->save();
            $unit->syncOwners($coOwners ?? []);

            // --- 步骤 2: 处理 Unit 级别的 Assets (Common Area) ---
            // 对应你的逻辑：has_unit_asset == 1，room_id = null
            if ($request->has_unit_assets == 1 && isset($request->unit_assets)) {
                foreach ($request->unit_assets as $assetData) {
                    if ($assetData['qty'] > 0) {
                        RoomAsset::create([
                            'id'       => (string) Str::ulid(),
                            'asset_id' => $assetData['id'],
                            'unit_id'  => $unit->id,
                            'room_id'  => null,
                            'quantity' => $assetData['qty'],
                            'condition' => 'Good',
                        ]);
                    }
                }
            }

            // --- 步骤 3: 处理 Rooms 和 Room 级别的 Assets ---
            if ($request->has_rooms && isset($request->rooms)) {
                foreach ($request->rooms as $roomIndex => $roomData) {
                    // 存储 Room
                    $room = new Room();
                    $room->id = (string) Str::ulid();
                    $room->unit_id = $unit->id;
                    $room->room_no = $roomData['room_no'];
                    $room->room_type = $roomData['room_type'];
                    $room->status = 'Vacant';
                    $room->save();

                    // 存储该 Room 下的 Assets
                    // 对应你的逻辑：room_id = 刚刚生成的id, unit_id = null
                    if (isset($roomData['assets'])) {
                        foreach ($roomData['assets'] as $assetData) {
                            if ($assetData['qty'] > 0) {
                                RoomAsset::create([
                                    'id'        => (string) Str::ulid(),
                                    'asset_id'  => $assetData['id'],
                                    'room_id'   => $room->id,
                                    'unit_id'   => null,
                                    'quantity'  => $assetData['qty'],
                                    'condition' => 'Good',
                                ]);
                            }
                        }
                    }
                }
            }

            if ($waterMeter !== null) app(UtilitySetupService::class)->saveWaterMeter($unit, $waterMeter);

            DB::commit();

            if (method_exists($unit, 'syncStatus')) {
                // 确保数据已加载
                $unit->syncStatus();
            }

            return redirect()->route('admin.properties.show', ['property' => $request->property_id])
                ->with('success', 'Unit created successfully!');
        } catch (\Illuminate\Validation\ValidationException $e) {
            DB::rollBack();
            throw $e;
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Error: ' . $e->getMessage())->withInput();
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request, Unit $unit)
    {
        if (Gate::denies('super-admin') && Gate::denies('unit.show room')) {
            return view('errors.403');
        }

        // Load Unit details needed by the show page
        $unit->load([
            'property',
            'owner',
        ]);
        $unit->loadCount([
            'rooms as vacant_rooms_count' => fn ($q) => $q->whereRaw("LOWER(TRIM(status)) = 'vacant'"),
            'rooms as occupied_rooms_count' => fn ($q) => $q->whereRaw("LOWER(TRIM(status)) = 'occupied'"),
            'rooms as maintenance_rooms_count' => fn ($q) => $q->whereRaw("LOWER(TRIM(status)) = 'maintenance'"),
        ]);

        // 1. 建立查詢關聯
        $query = $unit->rooms()
            ->with(['unit.owner:id,name,email', 'assets']);

        // 2. 處理搜尋 (Searching) - 严格匹配前端显示的列 (Room No, Type, Status, Asset Name)
        $query->search($request->input('search'));

        // 3. 處理排序 (Sorting) - 完美適配領導的 <x-table.th> 組件邏輯
        $sortMapping = [
            'r' => 'rooms.room_no',
            't' => 'rooms.room_type',
            's' => 'rooms.status',
            'c' => 'rooms.created_at',
        ];

        $sortParam = $request->query('sort');
        $field = Str::beforeLast($sortParam, '_');
        $direction = Str::afterLast($sortParam, '_');

        if (array_key_exists($field, $sortMapping) && in_array($direction, ['asc', 'desc'])) {
            $query->orderBy($sortMapping[$field], $direction);
        } else {
            $query->orderBy('rooms.room_no', 'asc'); // 預設排序
        }

        // 4. 分頁並保留 URL 參數
        $rooms = $query->paginate(10)->onEachSide(1)->appends($request->query());

        // 將結果綁定回 $unit
        $unit->setRelation('rooms', $rooms);

        return view('adminSide.rooms.unit.show', compact('unit', 'rooms'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        if (Gate::denies('super-admin') && Gate::denies('unit.edit')) {
            return view('errors.403');
        }

        // 1. 预加载 owner，这是最稳妥的
        // 这对应你在 Unit 模型里定义的 public function owner() { return $this->belongsTo(User::class, 'owner_id'); }
        $unit = Unit::with(['rooms', 'roomAssets', 'owner'])->findOrFail($id);
        if (! $this->canManageUnitOwners($unit)) {
            return view('errors.403');
        }

        // 2. 直接通过关联获取业主
        $currentOwner = $unit->owner; // 这就是 User 对象，如果没找到则为 null

        // 3. 其他逻辑保持不变
        $properties = Property::all();
        $targetProperty = Property::find($unit->property_id);
        $owners = $this->getAuthorizedOwners();
        $hasRoomsCount = $unit->rooms()->count() > 0 ? 1 : 0;

        // 权限判断现在变得非常安全：如果 $currentOwner 是 null，isOwnerAdmin 自动为 false
        $isOwnerAdmin = ($currentOwner && Auth::id() == $currentOwner->id && Auth::user()->role === 'ownerAdmin');

        $assetLibrary = $this->assetLibrary($owners);

        return view('adminSide.rooms.unit.edit', compact(
            'unit',
            'properties',
            'owners',
            'targetProperty',
            'assetLibrary',
            'hasRoomsCount',
            'isOwnerAdmin',
            'currentOwner'
        ));
    }
    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        if (Gate::denies('super-admin') && Gate::denies('unit.edit')) {
            return redirect()->back()->with('error', 'You have no permission.');
        }

        if ($request->has('water_meter') && !UtilitySetupService::canManageWaterMeters()) {
            return redirect()->back()->with('error', 'You have no permission.');
        }
        $waterMeter = $request->validate(['water_meter' => ['sometimes', 'array']])['water_meter'] ?? null;

        $unit = Unit::findOrFail($id);
        if ($waterMeter !== null) app(UtilitySetupService::class)->validateWaterMeter($waterMeter, $unit);

        // 1. 验证数据
        $validated = $request->validate([
            ...Unit::ADDRESS_RULES,
            'property_id' => 'required|exists:properties,id',
            'unit_no' => [
                'required',
                'string',
                Rule::unique('units')
                    ->where(fn($query) => $query->where('property_id', $request->property_id))
                    ->ignore($unit->id) // 排除当前 unit 自身
            ],
            'type'           => 'nullable|string|max:255',
            'owner_id'       => 'nullable|exists:users,id',
            'floor'          => ['nullable', new \App\Rules\UnitFloor],
            'management_fee' => 'nullable|numeric|min:0',
            'sqft'           => 'nullable|numeric|min:0',
            'has_rooms'      => 'required|Boolean',
        ]);

        $coOwners = $this->validateCoOwners($request, $validated['owner_id'] ?? null);
        if (! $this->canManageUnitOwners($unit)
            || ($coOwners !== null && Gate::denies('super-admin') && ($request->property_id !== $unit->property_id
                || ($request->owner_id && ! $this->getAuthorizedOwners()->contains('id', $request->owner_id))))) {
            return back()->with('error', 'You have no permission.');
        }

        try {
            DB::beginTransaction();
            $unit = Unit::whereKey($unit->id)->lockForUpdate()->firstOrFail();
            if (! $this->canManageUnitOwners($unit)) {
                DB::rollBack();

                return back()->with('error', 'You have no permission.');
            }
            $ownerIds = $coOwners ?? $unit->coOwnerIds();

            // --- 仅更新 Unit 基本资料 ---
            // 使用 $request->only() 或明确列出字段，防止恶意注入
            $unit->update([
                ...array_intersect_key($validated, Unit::ADDRESS_RULES),
                'property_id'         => $request->property_id,
                'owner_id'            => $request->owner_id,
                'unit_no'             => $request->unit_no,
                'type'                => $request->type,
                'block'               => $request->block,
                'floor'               => $request->floor,
                'sqft'                => $request->sqft,
                'electricity_acc_no'  => $request->electricity_acc_no,
                'water_acc_no'        => $request->water_acc_no,
                'status'              => $request->status, // 别忘了 status 字段
                'has_rooms'           => $request->has_rooms,
            ]);
            $unit->syncOwners($ownerIds);

            // --- 步骤 2: 移除清理逻辑 ---
            // 既然 Edit 页面不处理 Room 和 Assets，这里绝对不能执行 delete()
            // 否则每次点 Save，房间资产就全没了。

            if ($waterMeter !== null) app(UtilitySetupService::class)->saveWaterMeter($unit, $waterMeter);

            DB::commit();

            return redirect()->route('admin.properties.show', $request->property_id)
                ->with('success', 'Unit updated successfully!');
        } catch (\Illuminate\Validation\ValidationException $e) {
            DB::rollBack();
            throw $e;
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Update Failed: ' . $e->getMessage())->withInput();
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    private function canManageUnitOwners(Unit $unit): bool
    {
        if (Gate::allows('super-admin')) {
            return true;
        }

        $manager = get_effective_user();

        return $manager && (Unit::forViewing($manager)->whereKey($unit->id)->exists()
            || ($unit->owner_id === null && $unit->created_by === $manager->id));
    }

    public function destroy($id)
    {
        if (Gate::denies('super-admin') && Gate::denies('unit.delete')) {
            return redirect()->back()->with('error', 'You have no permission.');
        }
        try {
            DB::beginTransaction();

            // 1. 查找 Unit (确保它存在)
            $unit = Unit::findOrFail($id);

            // 2. 更新 Unit 自身状态为 Removed
            $unit->update(['status' => 'Removed']);

            // 3. 批量更新属于该 Unit 的所有 Rooms 状态为 Removed
            // 建议加上 where('status', '!=', 'Removed') 避免重复操作
            Room::where('unit_id', $id)->update(['status' => 'Removed']);

            DB::commit();

            return redirect()->back()
                ->with('success', 'Unit and all its rooms have been marked as removed.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Error while removing unit: ' . $e->getMessage());
        }
    }

    public function restore($id)
    {
        if (Gate::denies('super-admin') && Gate::denies('unit.delete')) {
            return redirect()->back()->with('error', 'You have no permission.');
        }

        try {
            DB::beginTransaction();

            // 1. 查找 Unit
            $unit = Unit::findOrFail($id);

            // 2. 恢复 Unit 自身状态为 Vacant
            $unit->update(['status' => 'Vacant']);

            // 3. 恢复该 Unit 下所有被标记为 Removed 的 Rooms
            // 这里特别加上 where('status', 'Removed') 是为了防止误触，只恢复之前被删掉的
            Room::where('unit_id', $id)
                ->where('status', 'Removed')
                ->update(['status' => 'Vacant']);

            DB::commit();
            return redirect()->back()->with('success', 'Unit and its rooms have been restored to Vacant.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Restore failed: ' . $e->getMessage());
        }
    }
}
