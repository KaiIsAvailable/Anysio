<?php

namespace App\Http\Controllers;

use App\Services\UtilitySetupService;

use App\Models\{Property, Room, Unit};
use App\Traits\RoleBasedDataTrait;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth, Gate, DB};
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use App\WorldCountries;

class PropertyController extends Controller
{
    use RoleBasedDataTrait;
    public function index(Request $request)
    {
        if (Gate::denies('super-admin') && Gate::denies('property.tab')) {
            return view('errors.403');
        }

        $search = trim((string) $request->input('search', ''));
        $user = get_effective_user();

        // Calculate from current units so existing stale parent statuses display correctly.
        $availabilitySql = Property::availabilityStatusSql($user);

        // 1. 构建基础查询，带上必要的 Join
        $query = Property::query()->forViewing($user)
            ->leftJoin('users as owners', 'properties.owner_id', '=', 'owners.id')
            ->leftJoin('users as creators', 'properties.created_by', '=', 'creators.id')
            ->select('properties.*', 'owners.name as owner_name', 'creators.name as creator_name')
            ->selectRaw("$availabilitySql AS availability_status")
            ->withCount([
                'units' => fn ($q) => $q->forViewing($user),
                'units as vacant_units_count' => fn ($q) => $q->forViewing($user)->whereRaw("LOWER(TRIM(status)) = 'vacant'"),
                'units as occupied_units_count' => fn ($q) => $q->forViewing($user)->whereRaw("LOWER(TRIM(status)) = 'occupied'"),
                'units as maintenance_units_count' => fn ($q) => $q->forViewing($user)->whereRaw("LOWER(TRIM(status)) = 'maintenance'"),
            ]);

        // 💡 重点：严格对齐 index.blade.php 中的 6 列 (Name, Type, Status, Owner, Address, Created)
        $sortMapping = [
            'n'  => 'properties.name',
            't'  => 'properties.type',
            'st' => DB::raw($availabilitySql),
            'o'  => 'owner_name',
            'a'  => 'properties.address',
            'cr' => 'properties.created_at',
        ];

        // 💡 重点：搜索只搜表格里显示的列 (Address 包含了 City, Postcode, State 所以一起搜)
        $query->search($search, $user)->withSearchMatches($search, $user);

        $sortParam = $request->query('sort');
        $field = Str::beforeLast($sortParam, '_');
        $direction = Str::afterLast($sortParam, '_');

        if (array_key_exists($field, $sortMapping) && in_array($direction, ['asc', 'desc'])) {
            $query->orderBy($sortMapping[$field], $direction);
        } else {
            $query->orderBy('properties.id', 'desc');
        }

        $properties = $query->paginate(10)->onEachSide(1)->appends($request->query());

        $manageableIds = $user ? Property::forManagement($user)->whereKey($properties->getCollection()->modelKeys())->pluck('id')->flip() : collect();
        foreach ($properties as $property) {
            $property->setAttribute('can_manage', $manageableIds->has($property->id));
        }

        return view('adminSide.rooms.property.index', compact('properties'));
    }

    public function create()
    {
        if (Gate::denies('super-admin') && Gate::denies('property.create')) {
            return view('errors.403');
        }

        $user = Auth::user();

        $isOwnerAdmin = $user->role === 'ownerAdmin';
        $isAgentAdmin = $user->role === 'agentAdmin';
        $isSuperAdmin = Gate::allows('super-admin');

        $owners = $this->getAuthorizedOwners();

        $propertyTypes = Property::propertyTypes();
        $worldCountries = WorldCountries::worldCountries();

        $currentOwner = $isOwnerAdmin ? $user : null;

        return view('adminSide.rooms.property.create', compact(
            'owners',
            'isOwnerAdmin',
            'isAgentAdmin',
            'isSuperAdmin',
            'currentOwner',
            'propertyTypes',
            'worldCountries'
        ));
    }

    public function store(Request $request)
    {
        if (Gate::denies('super-admin') && Gate::denies('property.create')) {
            return redirect()->back()->with('error', 'You have no permission.');
        }

        if ($request->has('water_meter') && !UtilitySetupService::canManageWaterMeters()) {
            return redirect()->back()->with('error', 'You have no permission.');
        }
        $waterMeter = $request->validate(['water_meter' => ['sometimes', 'array']])['water_meter'] ?? null;
        if ($waterMeter !== null) app(UtilitySetupService::class)->validateWaterMeter($waterMeter);

        $effectiveUser = get_effective_user();
        $effectiveUserId = $effectiveUser ? $effectiveUser->id : Auth::id();
        $validated = $request->validate([
            'name'     => 'required|string|max:255',
            ...Property::ADDRESS_RULES,
            'type'     => 'required',
            'owner_id'  => 'nullable|required_if:has_owner,1|exists:users,id'
        ]);

        if ($request->has_owner === '0') {
            $validated['owner_id'] = null;
        } else {
            // 如果没填 owner_id，则默认指向有效用户（管理员ID）
            $validated['owner_id'] = $request->owner_id ?? $effectiveUserId;
        }

        // 确保 created_by 记录的是管理层主账号 ID
        $validated['created_by'] = $effectiveUserId;

        $coOwners = $validated['owner_id'] ? $this->validateCoOwners($request, $validated['owner_id']) : [];
        if ($coOwners && ! $this->getAuthorizedOwners()->contains('id', $validated['owner_id'])) {
            return back()->with('error', 'You have no permission.');
        }

        DB::transaction(function () use ($validated, $waterMeter, $coOwners) {
            $property = Property::create($validated);
            $property->syncOwners($coOwners ?? []);
            if ($waterMeter !== null) app(UtilitySetupService::class)->saveWaterMeter($property, $waterMeter);
        });

        return redirect()->route('admin.properties.index')
            ->with('success', 'Property created successfully!');
    }

    public function show(Request $request, Property $property)
    {

        if (Gate::denies('super-admin') && Gate::denies('property.show unit')) {
            return view('errors.403');
        }
        
        $user = get_effective_user();
        if (! Property::forViewing($user)->whereKey($property->id)->exists()) {
            return view('errors.403');
        }
        $canManageProperty = $this->canManageProperty($property);

        $property->load('owner');
        $property->loadCount([
            'units as vacant_units_count' => fn ($q) => $q->forViewing($user)->whereRaw("LOWER(TRIM(status)) = 'vacant'"),
            'units as occupied_units_count' => fn ($q) => $q->forViewing($user)->whereRaw("LOWER(TRIM(status)) = 'occupied'"),
            'units as maintenance_units_count' => fn ($q) => $q->forViewing($user)->whereRaw("LOWER(TRIM(status)) = 'maintenance'"),
        ]);

        // 从当前 Property 下的单位开始查询
        $query = Unit::query()->forViewing($user)
            ->where('property_id', $property->id)
            ->leftJoin('users as owners', 'units.owner_id', '=', 'owners.id')
            ->select('units.*', 'owners.name as owner_name')
            ->withCount([
                'rooms',
                'rooms as vacant_rooms_count' => fn ($q) => $q->whereRaw("LOWER(TRIM(status)) = 'vacant'"),
                'rooms as occupied_rooms_count' => fn ($q) => $q->whereRaw("LOWER(TRIM(status)) = 'occupied'"),
                'rooms as maintenance_rooms_count' => fn ($q) => $q->whereRaw("LOWER(TRIM(status)) = 'maintenance'"),
            ]);

        // 💡 重点：搜索逻辑严格限制在 Unit No, Status 和 Owner Name
        $query->search($request->input('search'))->withSearchMatches($request->input('search'));

        $property->load(['units' => fn ($query) => $query->forViewing($user)]);

        // 💡 重点：排序白名单，严格对齐 show.blade.php 里的 4 个 TH
        $sortMapping = [
            'u' => 'units.unit_no',
            'o' => 'owner_name',
            's' => 'units.status',
        ];

        $sortParam = $request->query('sort');
        $field = Str::beforeLast($sortParam, '_');
        $direction = Str::afterLast($sortParam, '_');

        if (array_key_exists($field, $sortMapping) && in_array($direction, ['asc', 'desc'])) {
            $query->orderBy($sortMapping[$field], $direction);
        } else {
            $query->orderBy('units.unit_no', 'asc');
        }

        $units = $query->paginate(10)->onEachSide(1)->appends($request->query());

        return view('adminSide.rooms.property.show', compact('property', 'units', 'canManageProperty'));
    }

    public function edit(Property $property)
    {
        if ((Gate::denies('super-admin') && Gate::denies('property.edit')) || ! $this->canManageProperty($property)) {
            return view('errors.403');
        }

        $user = Auth::user();

        // 2. 调用 Trait 获取统一权限下的 Owners 列表
        $owners = $this->getAuthorizedOwners();

        // 4. 定义前端需要的状态标志
        $isOwnerAdmin = $user->role === 'ownerAdmin';
        $currentOwner = $isOwnerAdmin ? $user : null;

        // 注意：这里删掉了之前那个硬编码的 $owners = User::whereIn(...) 
        // 直接用上面 trait 返回的 $owners
        return view('adminSide.rooms.property.edit', compact('property', 'isOwnerAdmin', 'currentOwner', 'owners'));
    }

    public function update(Request $request, Property $property)
    {
        if ((Gate::denies('super-admin') && Gate::denies('property.edit')) || ! $this->canManageProperty($property)) {
            return redirect()->back()->with('error', 'You have no permission.');
        }

        if ($request->has('water_meter') && !UtilitySetupService::canManageWaterMeters()) {
            return redirect()->back()->with('error', 'You have no permission.');
        }
        $waterMeter = $request->validate(['water_meter' => ['sometimes', 'array']])['water_meter'] ?? null;
        if ($waterMeter !== null) app(UtilitySetupService::class)->validateWaterMeter($waterMeter, $property);

        $validated = $request->validate([
            'name'     => 'required|string|max:255',
            ...Property::ADDRESS_RULES,
            'type'     => 'required',
            'has_owner' => 'sometimes|required|boolean',
            'owner_id' => [
                Rule::excludeIf($request->has('has_owner') && ! $request->boolean('has_owner')),
                Rule::requiredIf($request->boolean('has_owner')),
                'nullable',
                'string',
                function ($attribute, $value, $fail) use ($property) {
                    if ($value !== $property->owner_id && ! $this->getAuthorizedOwners()->contains('id', $value)) {
                        $fail('Select an owner available to your account.');
                    }
                },
            ],
        ]);

        $validated['owner_id'] = $validated['owner_id'] ?? null;
        unset($validated['has_owner']);

        $coOwners = $validated['owner_id'] ? $this->validateCoOwners($request, $validated['owner_id']) : [];

        DB::transaction(function () use ($validated, $waterMeter, $property, $coOwners) {
            $property = Property::whereKey($property->id)->lockForUpdate()->firstOrFail();
            $ownerIds = $coOwners ?? $property->coOwnerIds();
            $property->update($validated);
            $property->syncOwners($ownerIds);
            if ($waterMeter !== null) app(UtilitySetupService::class)->saveWaterMeter($property, $waterMeter);
        });

        return redirect()->route('admin.properties.index')
            ->with('success', 'Property updated successfully!');
    }

    public function destroy($id)
    {
        if (Gate::denies('super-admin') && Gate::denies('property.delete')) {
            return redirect()->back()->with('error', 'You have no permission.');
        }

        if (! $this->canManageProperty(Property::findOrFail($id))) {
            return redirect()->back()->with('error', 'You have no permission.');
        }

        try {
            DB::beginTransaction();

            $property = Property::findOrFail($id);

            Property::where('id', $id)->update(['status' => 'Removed']);
            Unit::where('property_id', $id)->update(['status' => 'Removed']);
            Room::whereIn('unit_id', function ($query) use ($id) {
                $query->select('id')->from('units')->where('property_id', $id);
            })->update(['status' => 'Removed']);

            DB::commit();

            return redirect()->route('admin.properties.index')
                ->with('success', 'Property and all associated units/rooms have been marked as removed.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Error while removing property: ' . $e->getMessage());
        }
    }

    public function restore($id)
    {
        if (Gate::denies('super-admin') && Gate::denies('property.delete')) {
            return redirect()->back()->with('error', 'You have no permission.');
        }

        if (! $this->canManageProperty(Property::findOrFail($id))) {
            return redirect()->back()->with('error', 'You have no permission.');
        }

        try {
            DB::beginTransaction();

            Property::where('id', $id)->update(['status' => 'Vacant']);

            Unit::where('property_id', $id)
                ->where('status', 'removed')
                ->update(['status' => 'Vacant']);

            Room::whereIn('unit_id', function ($query) use ($id) {
                $query->select('id')->from('units')->where('property_id', $id);
            })
                ->where('status', 'removed')
                ->update(['status' => 'Vacant']);

            DB::commit();
            return redirect()->back()->with('success', 'Property and its units/rooms have been restored.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Restore failed: ' . $e->getMessage());
        }
    }
    private function canManageProperty(Property $property): bool
    {
        $manager = get_effective_user();

        return $manager && Property::forManagement($manager)->whereKey($property->id)->exists();
    }
}
