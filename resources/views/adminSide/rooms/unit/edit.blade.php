<x-app-layout>
    <div class="bg-gray-50 min-h-screen p-6">
        <div class="max-w-4xl mx-auto">

            {{-- 标题 --}}
            <div class="mb-6">
                <a href="{{ route('admin.properties.show', $targetProperty->id) }}" class="text-indigo-600 hover:text-indigo-900 text-sm font-medium flex items-center transition-colors">
                    <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path>
                    </svg>
                    Back to Units
                </a>
                <h1 class="text-2xl font-bold text-slate-900 mt-2">Edit Unit</h1>
            </div>

            <x-form.form :focus-errors="true" method="POST" action="{{ route('admin.units.update', $unit->id) }}">
                @csrf
                @method('PUT')

                <div class="bg-white shadow-lg rounded-t-xl p-6 space-y-8">
                    
                    {{-- 第一部分：关联关系 --}}
                    <section>
                        <h2 class="text-lg font-semibold text-slate-900 mb-4 border-b pb-2">Associations</h2>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label class="block text-sm font-medium text-slate-900 mb-1">Property</label>
                                
                                @if(isset($targetProperty))
                                    <div class="w-full px-4 py-2 bg-gray-100 border border-gray-200 rounded-lg text-slate-700 font-medium flex items-center shadow-sm">
                                        <svg class="w-4 h-4 mr-2 text-indigo-500" fill="currentColor" viewBox="0 0 20 20">
                                            <path d="M10.707 2.293a1 1 0 00-1.414 0l-7 7a1 1 0 001.414 1.414L4 10.414V17a1 1 0 001 1h2a1 1 0 001-1v-2a1 1 0 011-1h2a1 1 0 011 1v2a1 1 0 001 1h2a1 1 0 001-1v-6.586l.293.293a1 1 0 001.414-1.414l-7-7z"></path>
                                        </svg>
                                        {{ $targetProperty->name }}
                                    </div>
                                    <input type="hidden" name="property_id" value="{{ $targetProperty->id }}">
                                @else
                                    <select name="property_id" class="w-full rounded-lg border-gray-300 focus:ring-indigo-500 shadow-sm" required>
                                        <option value="">-- Choose Property --</option>
                                        @foreach($properties as $property)
                                            <option value="{{ $property->id }}" @selected(old('property_id') == $property->id)>
                                                {{ $property->display_name }}
                                            </option>
                                        @endforeach
                                    </select>
                                @endif
                            </div>

                            <div>
                                <x-form.input-label for="owner_selector" value="Primary Unit Owner" class="mb-1" />
                                @if($isOwnerAdmin && $currentOwner)
                                    <div class=" w-full px-4 py-2 bg-gray-100 border border-gray-200 rounded-lg text-slate-700 font-medium flex items-center shadow-sm">
                                        {{ $currentOwner->name }}
                                    </div>
                                    <input type="hidden" name="owner_id" value="{{ $currentOwner->id }}" id="owner_selector" onchange="filterAssetsByOwner()" data-user-id="{{ $currentOwner->id }}">
                                @else
                                    <select name="owner_id" id="owner_selector" class="w-full rounded-lg border-gray-300 focus:ring-indigo-500 shadow-sm">
                                        @foreach($owners as $owner)
                                            <option value="{{ $owner->id }}" 
                                                @selected(old('owner_id', $unit->owner_id) == $owner->id)>
                                                {{ $owner->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                @endif
                                <x-form.input-error :messages="$errors->get('owner_id')" class="mt-1" />
                            </div>
                            <x-form.co-owner-select :owners="$owners" :record="$unit" />
                        </div>
                    </section>

                    {{-- 第二部分：单位基本信息 --}}
                    <section>
                        <h2 class="text-lg font-semibold text-slate-900 mb-4 border-b pb-2">Unit Information</h2>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div>
                                <x-form.input-label value="Unit No." class="mb-1" required />
                                <x-form.text-input 
                                    type="text" 
                                    name="unit_no" 
                                    value="{{ old('unit_no', $unit->unit_no) }}" 
                                    class="w-full" 
                                    required 
                                />
                                <x-form.input-error :messages="$errors->get('unit_no')" class="mt-1" />
                            </div>
                            <div>
                                <x-form.input-label value="Type" class="mb-1" />
                                <x-form.text-input 
                                    type="text" 
                                    name="type" 
                                    value="{{ old('type', $unit->type) }}" 
                                    class="w-full" 
                                />
                                <x-form.input-error :messages="$errors->get('type')" class="mt-1" />
                            </div>
                            <div>
                                <x-form.input-label value="Block / Tower" class="mb-1" required />
                                <x-form.text-input 
                                    type="text" 
                                    name="block" 
                                    value="{{ old('block', $unit->block) }}"
                                    class="w-full" 
                                    required 
                                />
                                <x-form.input-error :messages="$errors->get('block')" class="mt-1" />
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-4">
                            <div>
                                <x-form.input-label value="Floor" class="mb-1" />
                                <x-form.text-input 
                                    type="text" 
                                    name="floor"
                                    placeholder="e.g. G or 2"
                                    pattern="G|(?:\+|-)?[0-9]+"
                                    title="Enter G for Ground Floor or a whole floor number."
                                    value="{{ old('floor', $unit->floor) }}"
                                    class="w-full" 
                                />
                                <x-form.input-error :messages="$errors->get('floor')" class="mt-1" />
                            </div>
                            <div>
                                <x-form.input-label value="Size (Sqft)" class="mb-1" />
                                <div class="relative">
                                    <x-form.text-input 
                                        type="number" 
                                        name="sqft" 
                                        value="{{ old('sqft', $unit->sqft) }}" 
                                        class="w-full" 
                                        min="0" 
                                    />
                                </div>
                                <x-form.input-error :messages="$errors->get('sqft')" class="mt-1" />
                            </div>
                        </div>
                    </section>

                    @include('adminSide.rooms.unit.partials.address-fields')

                    {{-- 第三部分：公用事业账号 --}}
                    <section>
                        <h2 class="text-lg font-semibold text-slate-900 mb-4 border-b pb-2">Utilities & Status</h2>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-slate-900 mb-1">Electricity Acc No. (TNB)</label>
                                <input type="text" name="electricity_acc_no" value="{{ old('electricity_acc_no', $unit->electricity_acc_no) }}" 
                                    class="w-full rounded-lg border-gray-300 focus:ring-indigo-500 shadow-sm" pattern="[0-9]{12}" maxlength="12" minlength="12" inputmode="numeric" title="Must be exactly 12 digits">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-slate-900 mb-1">Water Acc No. (Air Selangor/SAJ)</label>
                                <input type="text" name="water_acc_no" value="{{ old('water_acc_no', $unit->water_acc_no) }}" 
                                    class="w-full rounded-lg border-gray-300 focus:ring-indigo-500 shadow-sm" pattern="[0-9]{16}" maxlength="16" minlength="16" inputmode="numeric" title="Must be exactly 16 digits">
                            </div>
                        </div>

                        <div class="mt-4">
                            <label class="block text-sm font-medium text-slate-900 mb-1">Status</label>
                            <select name="status" class="w-full rounded-lg border-gray-300 focus:ring-indigo-500 shadow-sm" required>
                                @php
                                    $statusOptions = ['Vacant', 'Occupied', 'Maintenance'];
                                    $savedStatus = trim((string) old('status', $unit->status));
                                    $currentStatus = match (strtolower($savedStatus)) {
                                        'vacant' => 'Vacant',
                                        'occupied' => 'Occupied',
                                        'maintenance', 'under maintenance', 'cleaning' => 'Maintenance',
                                        default => '',
                                    };
                                @endphp
                                @if(!in_array($currentStatus, $statusOptions, true))
                                    <option value="" selected disabled>Select status</option>
                                @endif
                                @foreach($statusOptions as $status)
                                    <option value="{{ $status }}" @selected($currentStatus === $status)>{{ $status }}</option>
                                @endforeach
                            </select>
                        </div>
                    </section>

                    {{-- Hidden field for has_rooms to maintain form submission --}}
                    <input type="hidden" name="has_rooms" value="{{ old('has_rooms', $hasRoomsCount) }}">
                    
                    {{-- 操作按钮 --}}
                    <x-utilities.water-meter-fields :location="$unit" />
                </div>

                <x-form.sticky-actions>
                    <a href="{{ route('admin.properties.show', $targetProperty->id) }}" class="px-6 py-2 text-slate-700 font-bold border rounded-lg hover:bg-gray-50">Cancel</a>
                    <x-form.primary-button loading="loading" type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2 px-8 rounded-lg shadow-md transition">
                        Update Unit
                    </x-form.primary-button>
                </x-form.sticky-actions>
            </x-form.form>
        </div>
    </div>
</x-app-layout>
