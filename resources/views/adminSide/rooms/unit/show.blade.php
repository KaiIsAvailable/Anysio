<x-app-layout>
    <div class="py-12 bg-gray-50 min-h-screen font-sans">
        <div class="max-w-page mx-auto px-4 sm:px-6 lg:px-8">

            <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 mb-8">
                <div>
                    <nav class="flex mb-2 text-xs font-medium uppercase tracking-wider text-gray-400">
                        <a href="{{ route('admin.properties.index') }}" class="hover:text-indigo-600 transition-colors">Properties</a>
                        <span class="mx-2">/</span>
                        <a href="{{ route('admin.properties.show', $unit->property->id) }}" class="hover:text-indigo-600 transition-colors">{{ $unit->property->display_name }}</a>
                        <span class="mx-2">/</span>
                        <span class="text-indigo-600">Unit {{ $unit->display_name }}</span>
                    </nav>
                    <h1 class="text-3xl font-bold text-slate-900 tracking-tight">Unit {{ $unit->display_name }} <span class="text-indigo-600">Rooms</span></h1>
                    <p class="mt-2 text-sm text-gray-500 italic">Manage and organize rooms within this unit.</p>
                </div>
                <div class="flex flex-shrink-0 flex-wrap items-center gap-3" x-data="{creatingRoom: false, editingUnit: false}">
                    @canany(['super-admin', 'unit.edit'])
                        <x-form.secondary-button
                            loading="editingUnit"
                            @click="editingUnit = true; window.location.href = '{{ route('admin.units.edit', $unit->id) }}'">
                            <svg x-show="!editingUnit" class="mr-2 inline-block h-4 w-4 align-middle" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                            </svg>
                            Edit Unit
                        </x-form.secondary-button>
                    @endcanany
                    @canany(['super-admin', 'room.create'])
                    <x-form.primary-button
                        type="button"
                        loading="creatingRoom"
                        @click="creatingRoom = true; window.location.href = '{{ route('admin.rooms.create', ['unit_id' => $unit->id]) }}'">

                        <svg x-show="!creatingRoom" class="w-4 h-4 mr-2 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
                        </svg>
                        Add New Room
                    </x-form.primary-button>
                    @endcanany
                    <x-maintenance.history :leasable="$unit" />
                </div>
            </div>


            {{-- Unit Details --}}
            <div class="bg-white rounded-xl shadow-sm border border-slate-200/80 overflow-hidden mb-8">
                {{-- Header --}}
                <div class="px-6 py-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3 bg-slate-50/50">
                    <h2 class="text-base font-semibold text-slate-900">
                        Unit Details
                    </h2>

                    @php
                        $unitBadge = get_status_badge($unit->status ?? null);
                    @endphp

                    <section class="flex flex-wrap items-center gap-3" data-unit-header-status-summary aria-label="Unit status and room counts">
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $unitBadge }}">
                            {{ ucfirst($unit->status ?? 'N/A') }}
                        </span>
                        <x-table.status-counts :inline="true" :counts="[
                            'Vacant' => $unit->vacant_rooms_count ?? 0,
                            'Occupied' => $unit->occupied_rooms_count ?? 0,
                            'Maintenance' => $unit->maintenance_rooms_count ?? 0,
                        ]" />
                    </section>

                </div>

                {{-- Body --}}
                <div class="px-6 py-6">

                    <dl class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-x-8 gap-y-6">

                        {{-- Unit Number --}}
                        <div>
                            <dt class="text-xs font-semibold text-slate-400 uppercase tracking-wider">
                                Unit No
                            </dt>

                            <dd class="text-sm font-medium text-slate-900 mt-1">
                                {{ $unit->display_name }}
                            </dd>
                        </div>

                        {{-- Unit Number --}}
                        <div>
                            <dt class="text-xs font-semibold text-slate-400 uppercase tracking-wider">
                                Type
                            </dt>

                            <dd class="text-sm font-medium text-slate-900 mt-1">
                                {{ $unit->type ?? '—' }}
                            </dd>
                        </div>

                        {{-- Block --}}
                        <div>
                            <dt class="text-xs font-semibold text-slate-400 uppercase tracking-wider">
                                Block
                            </dt>

                            <dd class="text-sm font-medium text-slate-900 mt-1">
                                {{ $unit->block ?? '—' }}
                            </dd>
                        </div>

                        {{-- Floor --}}
                        <div>
                            <dt class="text-xs font-semibold text-slate-400 uppercase tracking-wider">
                                Floor
                            </dt>

                            <dd class="text-sm font-medium text-slate-900 mt-1">
                                {{ $unit->floor ?? '—' }}
                            </dd>
                        </div>

                        {{-- Rooms --}}
                        <div>
                            <dt class="text-xs font-semibold text-slate-400 uppercase tracking-wider">
                                Rooms
                            </dt>

                            <dd class="text-sm font-medium text-slate-900 mt-1">
                                {{ $rooms->total() }}
                            </dd>
                        </div>

                        {{-- SQFT --}}
                        <div>
                            <dt class="text-xs font-semibold text-slate-400 uppercase tracking-wider">
                                SQFT
                            </dt>

                            <dd class="text-sm font-medium text-slate-900 mt-1">
                                {{ $unit->sqft ? $unit->sqft . ' sqft' : '—' }}
                            </dd>
                        </div>

                        {{-- Property --}}
                        <div>
                            <dt class="text-xs font-semibold text-slate-400 uppercase tracking-wider">
                                Property
                            </dt>

                            <dd class="text-sm mt-1">
                                <span class="font-medium text-slate-900">
                                    {{ $unit->property?->display_name ?? '—' }}
                                </span>

                                @if($unit->property?->address)
                                    <span class="block text-xs text-slate-500 mt-0.5">
                                        {{ $unit->property->address }}
                                    </span>
                                @endif
                            </dd>
                        </div>

                        {{-- Owner --}}
                        <div>
                            <dt class="text-xs font-semibold text-slate-400 uppercase tracking-wider">
                                Owner
                            </dt>

                            <dd class="text-sm mt-1">
                                @if($unit->owner)
                                    <a href="{{ route('admin.owners.show', $unit->owner->owner->id) }}" class="font-semibold text-indigo-600 hover:text-indigo-900 hover:underline">
                                        {{ $unit->owner->name }}
                                    </a>

                                    <span class="block text-xs text-slate-500 mt-0.5">
                                        {{ $unit->owner->email ?? '—' }}
                                    </span>
                                @else
                                    <span class="text-slate-500">
                                        No Owner
                                    </span>
                                @endif
                            </dd>
                        </div>


                        {{-- Electricity --}}
                        <div>
                            <dt class="text-xs font-semibold text-slate-400 uppercase tracking-wider">
                                Electricity
                            </dt>

                            <dd class="text-sm font-medium text-slate-900 mt-1 font-mono">
                                {{ $unit->electricity_acc_no ?? '—' }}
                            </dd>
                        </div>

                        {{-- Water --}}
                        <div>
                            <dt class="text-xs font-semibold text-slate-400 uppercase tracking-wider">
                                Water
                            </dt>

                            <dd class="text-sm font-medium text-slate-900 mt-1 font-mono">
                                {{ $unit->water_acc_no ?? '—' }}
                            </dd>
                        </div>

                        {{-- Indah Water --}}
                        <div>
                            <dt class="text-xs font-semibold text-slate-400 uppercase tracking-wider">
                                Indah Water
                            </dt>

                            <dd class="text-sm font-medium text-slate-900 mt-1 font-mono">
                                {{ $unit->indah_water_acc_no ?? '—' }}
                            </dd>
                        </div>

                        <div class="col-span-full">
                            <dt class="text-xs font-semibold uppercase tracking-wider text-slate-400">Unit Address</dt>
                            <dd class="mt-1 whitespace-pre-line text-sm font-medium text-slate-900">{{ implode(', ', array_filter([$unit->address, trim($unit->postcode.' '.$unit->city), $unit->state])) ?: 'Not provided' }}</dd>
                        </div>
                        <x-utilities.water-meter-details :location="$unit" />
                    </dl>

                </div>
            </div>

            <div class="bg-white rounded-xl shadow-lg overflow-hidden border border-gray-100">
                <div class="p-5 border-b border-gray-100 bg-white">
                    <div class="flex flex-col md:flex-row justify-between items-center gap-4">
                        <h2 class="text-lg font-semibold text-slate-800 italic">Listing Rooms</h2>

                        <x-form.form method="GET" action="{{ route('admin.units.show', $unit->id) }}" class="flex items-stretch gap-2">
                            <!--<a href="{{ route('admin.roomAsset.index') }}" 
                            class="inline-flex items-center px-4 py-2.5 text-sm font-medium text-indigo-600 bg-indigo-50 border border-indigo-200 rounded-lg hover:bg-indigo-100 transition-colors">
                                <svg class="h-5 w-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                                </svg>
                                View Room Assets
                            </a>-->
                            <x-table.search placeholder="Search room, owner, type, status, asset, date..." />
                        </x-form.form>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    @if($unit->rooms->count() > 0)
                    <table class="table-fixed w-full min-w-[1200px] divide-y divide-gray-200 text-left">
                        <thead class="bg-gray-50">
                            <tr>
                                {{-- 逻辑：如果是 Unit Only 就只显示文字，不给排序；如果有 Room 才给排序 --}}
                                @if($unit->has_rooms
                                < 1)
                                    <x-table.th name="Room No" sortField="r" />
                                @else
                                <x-table.th name="Unit Only" />
                                @endif
                                <x-table.th name="Owner" />
                                <x-table.th name="Type" sortField="t" />
                                <x-table.th name="Status" sortField="s" />
                                <x-table.th name="Assets" />
                                <x-table.th name="Created" sortField="c" />

                                @canany(['super-admin', 'room.edit', 'room.delete'])
                                <x-table.th name="Actions" />
                                @endcanany
                            </tr>
                        </thead>

                        <tbody class="bg-white divide-y divide-gray-200">
                            @foreach($rooms as $room)
                            @php
                            $status = $room->status;
                            $badge = get_status_badge($status);
                            $assetNames = $room->assets->pluck('name')->filter()->unique()->values();
                            @endphp
                            <tr class="hover:!bg-indigo-50 transition-colors cursor-pointer group duration-150"
                                data-href="{{ route('admin.rooms.show', $room->id) }}"
                                @canany(['super-admin', 'room.show' ])
                                onclick="window.location=this.dataset.href"
                                @endcanany>

                                {{-- 💡 核心修复点：拿掉 whitespace-nowrap，并加上固定宽度和自动折行 --}}
                                <td class="px-6 py-4">
                                    <div class="flex items-center">
                                        <div class="flex-shrink-0 h-10 w-10 bg-indigo-100 rounded-full flex items-center justify-center text-indigo-700 font-bold shadow-sm">
                                            {{ strtoupper(substr($room->room_no ?? 'R', 0, 1)) }}
                                        </div>
                                        <div class="ml-4 w-[140px] whitespace-normal break-words">
                                            <div class="ml-3 text-sm font-medium text-gray-900">
                                                {{ $room->display_name }}
                                            </div>
                                        </div>
                                    </div>
                                </td>

                                <td class="px-6 py-4">
                                    <div class="text-sm font-medium text-slate-900">{{ $room->unit->owner->name ?? '-' }}</div>
                                    <div class="text-xs text-gray-500">{{ $room->unit->owner->email ?? '-' }}</div>
                                </td>

                                <td class="px-6 py-4 text-sm text-slate-900">{{ $room->room_type ?? '-' }}</td>

                                <td class="px-6 py-4 text-sm">
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-medium {{ $badge }}">
                                        {{ ucfirst($room->status ?? '-') }}
                                    </span>
                                </td>

                                <td class="px-6 py-4 text-sm text-slate-900">
                                    @if($assetNames->count())
                                    <div class="flex flex-wrap gap-1">
                                        @foreach($assetNames->take(3) as $n)
                                        <span class="px-2 py-0.5 rounded-full text-[10px] bg-gray-100 text-gray-700 border border-gray-200">{{ $n }}</span>
                                        @endforeach
                                        @if($assetNames->count() > 3)
                                        <span class="text-[10px] text-gray-400 font-medium">+{{ $assetNames->count() - 3 }} more</span>
                                        @endif
                                    </div>
                                    @else
                                    <span class="text-gray-300 italic text-xs">No assets</span>
                                    @endif
                                </td>

                                <td class="px-6 py-4 text-sm text-slate-900">{{ $room->created_at ? dateFormat($room->created_at) : '' }}</td>

                                @canany(['super-admin', 'room.edit', 'room.delete'])
                                <td class="px-6 py-4 whitespace-nowrap text-center text-sm font-medium">
                                    <div class="flex items-center justify-center space-x-2" onclick="event.stopPropagation();">
                                        @canany(['super-admin', 'room.edit'])
                                        <a href="{{ route('admin.rooms.edit', $room->id) }}"
                                            class="p-2 text-indigo-600 hover:text-indigo-900 bg-indigo-50 hover:bg-indigo-100 rounded-lg transition-colors"
                                            title="Edit">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                            </svg>
                                        </a>
                                        @endcanany

                                        @canany(['super-admin', 'room.delete'])
                                        @if(strtolower($room->status ?? '') !== 'inactive')

                                        <form action="{{ route('admin.rooms.destroy', $room->id) }}" method="POST"
                                            onsubmit="return confirm('Delete room {{ addslashes($room->room_no ?? $room->id) }}? This will mark the room and its assets inactive.');"
                                            class="inline-block">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                class="p-2 text-red-600 hover:text-red-900 bg-red-50 hover:bg-red-100 rounded-lg transition-colors"
                                                title="Delete">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                                </svg>
                                            </button>
                                        </form>
                                        @else
                                        <form action="{{ route('admin.rooms.restore', $room->id) }}" method="POST"
                                            onsubmit="return confirm('Restore room {{ addslashes($room->room_no ?? $room->id) }}?');"
                                            class="inline-block">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit"
                                                class="p-2 text-green-600 hover:text-green-900 bg-green-50 hover:bg-green-100 rounded-lg transition-colors"
                                                title="Restore">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6"></path>
                                                </svg>
                                            </button>
                                        </form>
                                        @endif
                                        @endcanany
                                    </div>
                                </td>
                                @endcan
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                    @else
                    <div class="text-center py-20 bg-white">
                        <h3 class="text-lg font-medium text-slate-900">No rooms assigned to this unit</h3>
                        <p class="mt-1 text-gray-500">Add the first room to get started.</p>
                    </div>
                    @endif


                </div>

                @if($rooms->hasPages())
                <div class="bg-white px-6 py-4 border-t border-gray-100">
                    {{ $rooms->links() }}
                </div>
                @endif
            </div>

            <x-table.place-invoices type="unit" :place="$unit" class="mt-8" />

        </div>
    </div>
</x-app-layout>
