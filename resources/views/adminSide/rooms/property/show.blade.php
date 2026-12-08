<x-app-layout>
    <div class="py-12 bg-gray-50 min-h-screen font-sans">
        <div class="max-w-page mx-auto px-4 sm:px-6 lg:px-8">

            <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 mb-8">
                <div>
                    <nav class="flex mb-2 text-xs font-medium uppercase tracking-wider text-gray-400">
                        <a href="{{ route('admin.properties.index') }}" class="hover:text-indigo-600 transition-colors">Properties</a>
                        <span class="mx-2">/</span>
                        <span class="text-indigo-600">{{ $property->display_name }}</span>
                    </nav>
                    <h1 class="text-3xl font-bold text-slate-900 tracking-tight">{{ $property->display_name }}</h1>
                    @if($property->full_address)
                    <div class="mt-2 flex items-center text-sm text-gray-500">
                        <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                        {{ $property->full_address }}
                    </div>
                    @endif
                </div>
                <div class="flex flex-shrink-0 flex-wrap items-center gap-3" x-data="{creatingUnit: false, editingProperty: false}">
                    @canany(['super-admin', 'property.edit'])
                    @if($canManageProperty)
                        <x-form.secondary-button
                            loading="editingProperty"
                            @click="editingProperty = true; window.location.href = '{{ route('admin.properties.edit', $property->id) }}'">
                            <svg x-show="!editingProperty" class="mr-2 inline-block h-4 w-4 align-middle" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                            </svg>
                            Edit Property
                        </x-form.secondary-button>
                    @endif
                    @endcanany
                    @canany(['super-admin', 'unit.create'])
                    <x-form.primary-button
                        type="button"
                        loading="creatingUnit"
                        @click="creatingUnit = true; window.location.href = '{{ route('admin.units.create', ['property_id' => $property->id]) }}'">

                        <svg x-show="!creatingUnit" class="w-4 h-4 mr-2 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
                        </svg>
                        Add New Unit
                    </x-form.primary-button>
                    @endcanany
                    <x-maintenance.history :leasable="$property" />
                </div>
            </div>


            {{-- Property Details --}}
            <div class="bg-white rounded-xl shadow-sm border border-slate-200/80 overflow-hidden mb-8">
                
                {{-- Header --}}
                <div class="px-6 py-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3 bg-slate-50/50">
                    <h2 class="text-base font-semibold text-slate-900">
                        Property Details
                    </h2>
                    @php
                        $propertyStatus = $property->unit_summary_status;
                        $propertyBadge = get_status_badge($propertyStatus);
                    @endphp
                    <section class="flex flex-wrap items-center gap-3" data-property-status-summary aria-label="Property status and unit counts">
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $propertyBadge }}">
                            {{ $propertyStatus ?? '—' }}
                        </span>
                        <x-table.status-counts :inline="true" :counts="[
                            'Vacant' => $property->vacant_units_count ?? 0,
                            'Occupied' => $property->occupied_units_count ?? 0,
                            'Maintenance' => $property->maintenance_units_count ?? 0,
                        ]" />
                    </section>
                </div>

                {{-- Body --}}
                <div class="px-6 py-6">
                    <dl class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-x-8 gap-y-6">

                        {{-- Property Name --}}
                        <div>
                            <dt class="text-xs font-semibold text-slate-400 uppercase tracking-wider">
                                Property Name
                            </dt>
                            <dd class="text-sm font-medium text-slate-900 mt-1">
                                {{ $property->display_name }}
                            </dd>
                        </div>

                        {{-- Owner (with clickable link) --}}
                        <div>
                            <dt class="text-xs font-semibold text-slate-400 uppercase tracking-wider">
                                Owner
                            </dt>
                            <dd class="text-sm mt-1">
                                @if($property->owner)
                                    <a href="{{ route('admin.owners.show', $property->owner->owner->id) }}" class="font-semibold text-indigo-600 hover:text-indigo-900 hover:underline">
                                        {{ $property->owner->name }}
                                    </a>
                                    <span class="block text-xs text-slate-500 mt-0.5">{{ $property->owner->email }}</span>
                                @else
                                    <span class="text-slate-500">No Owner</span>
                                @endif
                            </dd>
                        </div>

                        {{-- Property Type --}}
                        <div>
                            <dt class="text-xs font-semibold text-slate-400 uppercase tracking-wider">
                                Property Type
                            </dt>
                            <dd class="text-sm font-medium text-slate-900 mt-1">
                                {{ $property->type ?? '—' }}
                            </dd>
                        </div>

                        {{-- Address (Span 2 columns) --}}
                        <div class="md:col-span-2">
                            <dt class="text-xs font-semibold text-slate-400 uppercase tracking-wider">
                                Address
                            </dt>
                            <dd class="text-sm font-medium text-slate-800 mt-1">
                                {{ $property->full_address ?: '—' }}
                            </dd>
                        </div>

                        {{-- Created --}}
                        <div>
                            <dt class="text-xs font-semibold text-slate-400 uppercase tracking-wider">
                                Created Date
                            </dt>
                            <dd class="text-sm font-medium text-slate-800 mt-1">
                                {{ $property->created_at ? dateFormat($property->created_at) : '—' }}
                            </dd>
                        </div>

                        <x-utilities.water-meter-details :location="$property" />
                    </dl>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-lg overflow-hidden border border-gray-100">
                <div class="p-5 border-b border-gray-100 bg-white">
                    <div class="flex flex-col md:flex-row justify-between items-center gap-4">
                        <h2 class="text-lg font-semibold text-slate-800 italic">Listing Units</h2>

                        <x-form.form method="GET" action="{{ route('admin.properties.show', $property->id) }}" class="flex items-stretch gap-2">
                            <div class="flex items-stretch">
                                <!--<a href="{{ route('admin.roomAsset.index') }}" 
                                class="inline-flex items-center px-5 py-2.5 text-sm font-medium text-indigo-600 bg-indigo-50 border border-indigo-200 rounded-lg hover:bg-indigo-100 transition-colors mr-4">
                                    <svg class="h-5 w-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                                    </svg>
                                    View Room Assets
                                </a>-->
                                <x-table.search placeholder="Search unit, owner, utilities, room..." />
                            </div>
                        </x-form.form>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="table-auto w-full min-w-[1000px] divide-y divide-gray-200 text-left">
                        <thead class="bg-gray-50">
                            <tr>
                                <x-table.th name="Unit No" sortField="u" />
                                <x-table.th name="Owner" sortField="o" />
                                <x-table.th name="Unit Info" />
                                <x-table.th name="Utilities Info" />
                                <x-table.th name="Status" sortField="s" />
                                @canany(['super-admin', 'unit.edit', 'unit.delete'])
                                <x-table.th name="Action" />
                                @endcanany
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            @foreach($units as $unit)
                            @php
                            $uBadge = get_status_badge($unit->status ?? null);
                            $uStatus = $unit->status;
                            @endphp
                            <tr class="hover:bg-indigo-50 transition-colors cursor-pointer group"
                                @canany(['super-admin', 'unit.show room' ])
                                onclick="window.location='{{ route('admin.units.show', $unit->id) }}'"
                                @endcanany
                                style="cursor: pointer;">

                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="flex items-center">
                                        <div class="flex-shrink-0 h-10 w-10 bg-indigo-100 rounded-full flex items-center justify-center text-indigo-700 font-bold shadow-sm">
                                            {{ mb_strtoupper(mb_substr($unit->unit_no ?? 'U', 0, 1, 'UTF-8')) }}
                                        </div>
                                        <div class="ml-4">
                                            <div class="text-sm font-medium text-gray-900">{{ $unit->display_name }}</div>
                                            <div class="text-xs text-gray-400">{{ $unit->rooms_count }} Rooms</div>
                                        </div>
                                    </div>
                                </td>

                                <td class="px-6 py-4 text-sm text-slate-600">
                                    <div class="text-sm font-medium text-slate-900">
                                        @if($unit->owner)
                                            <a href="{{ route('admin.owners.show', $unit->owner->owner->id) }}" class="font-semibold text-indigo-600 hover:text-indigo-900 hover:underline">
                                                {{ $unit->owner->name }}
                                            </a>
                                        @else
                                            <span class="text-slate-400 italic">-</span>
                                        @endif
                                    </div>
                                    <div class="text-xs text-gray-500 mt-0.5">{{ $unit->owner->email ?? '-' }}</div>
                                </td>

                                <td class="px-6 py-4 text-sm">
                                    <div class="space-y-1">
                                        <div class="text-xs text-slate-600 flex justify-between gap-3">
                                            <span class="font-medium text-slate-500">Type</span>
                                            <span class="text-sm font-medium text-gray-900">{{ $unit->type ?? '-' }}</span>
                                        </div>
                                        <div class="text-xs text-slate-600 flex justify-between gap-3">
                                            <span class="font-medium text-slate-500">Block</span>
                                            <span class="text-sm font-medium text-gray-900">{{ $unit->block ?? '-' }}</span>
                                        </div>
                                        <div class="text-xs text-slate-600 flex justify-between gap-3">
                                            <span class="font-medium text-slate-500">Floor</span>
                                            <span class="text-sm font-medium text-gray-900">{{ $unit->floor ?? '-' }}</span>
                                        </div>
                                        <div class="text-xs text-slate-600 flex justify-between gap-3">
                                            <span class="font-medium text-slate-500">Sqft</span>
                                            <span class="text-sm font-medium text-gray-900">{{ $unit->sqft ? $unit->sqft . ' sqft' : '-' }}</span>
                                        </div>
                                    </div>
                                </td>

                                <td class="px-6 py-4 text-sm">
                                    <div class="space-y-1">
                                        <div class="text-xs text-slate-600 flex justify-between gap-3">
                                            <span class="font-medium text-slate-500">Electric</span>
                                            <span class="text-sm font-medium text-gray-900">{{ $unit->electricity_acc_no ?? '-' }}</span>
                                        </div>
                                        <div class="text-xs text-slate-600 flex justify-between gap-3">
                                            <span class="font-medium text-slate-500">Water</span>
                                            <span class="text-sm font-medium text-gray-900">{{ $unit->water_acc_no ?? '-' }}</span>
                                        </div>
                                        <div class="text-xs text-slate-600 flex justify-between gap-3">
                                            <span class="font-medium text-slate-500">Indah Water</span>
                                            <span class="text-sm font-medium text-gray-900">{{ $unit->indah_water_acc_no ?? '-' }}</span>
                                        </div>
                                    </div>
                                </td>

                                <td class="px-6 py-4 whitespace-nowrap" data-unit-status-summary>
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-medium {{ $uBadge }}">
                                        {{ ucfirst($uStatus) }}
                                    </span>
                                    <x-table.status-counts :counts="[
                                        'Vacant' => $unit->vacant_rooms_count ?? 0,
                                        'Occupied' => $unit->occupied_rooms_count ?? 0,
                                        'Maintenance' => $unit->maintenance_rooms_count ?? 0,
                                    ]" />
                                </td>

                                @canany(['super-admin', 'unit.edit', 'unit.delete'])
                                <td class="px-6 py-4 whitespace-nowrap text-center text-sm font-medium">
                                    <div class="flex items-center justify-center space-x-2" onclick="event.stopPropagation();">
                                        @canany(['super-admin', 'unit.edit'])
                                        <a href="{{ route('admin.units.edit', $unit->id) }}" class="p-2 text-indigo-600 hover:text-indigo-900 bg-indigo-50 rounded-lg" title="Edit Unit">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                            </svg>
                                        </a>
                                        @endcanany

                                        @canany(['super-admin', 'unit.delete'])
                                        @if($unit->status == 'Removed' && $property->status != 'Removed')
                                        {{-- Restore Unit 按钮 --}}
                                        <form action="{{ route('admin.units.restore', $unit->id) }}" method="POST" class="inline-block"
                                            onsubmit="return confirm('Restore unit {{ addslashes($unit->unit_number) }}? This will set the unit and all its rooms back to Vacant.');">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit"
                                                class="p-2 text-green-600 hover:text-green-900 bg-green-50 hover:bg-green-100 rounded-lg transition-colors"
                                                title="Restore Unit">
                                                {{-- 恢复图标 --}}
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6"></path>
                                                </svg>
                                            </button>
                                        </form>
                                        @else
                                        @if($property->status != 'Removed')
                                        {{-- Destroy (Remove) Unit 按钮 --}}
                                        <form action="{{ route('admin.units.destroy', $unit->id) }}" method="POST" class="inline-block"
                                            onsubmit="return confirm('Delete unit {{ addslashes($unit->unit_number) }}? This will mark the unit and all its rooms as Removed.');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                class="p-2 text-red-600 hover:text-red-900 bg-red-50 hover:bg-red-100 rounded-lg transition-colors"
                                                title="Remove Unit">
                                                {{-- 删除图标 --}}
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                                </svg>
                                            </button>
                                        </form>
                                        @endif
                                        @endif
                                        @endcanany
                                    </div>
                                </td>
                                @endcan
                            </tr>
                            <x-table.search-matches
                                :label="'Unit '.$unit->display_name"
                                :rooms="$unit->relationLoaded('rooms') ? $unit->rooms : collect()"
                                :colspan="\Illuminate\Support\Facades\Gate::any(['super-admin', 'unit.edit', 'unit.delete']) ? 6 : 5"
                            />
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if($units->hasPages())
                <div class="bg-white px-6 py-4 border-t border-gray-100">
                    {{ $units->links() }}
                </div>
                @endif
            </div>

            <x-table.place-invoices type="property" :place="$property" class="mt-8" />

        </div>
    </div>
</x-app-layout>
