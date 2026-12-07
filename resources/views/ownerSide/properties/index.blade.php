<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('My Properties') }}</h2>
    </x-slot>

    <div class="min-h-screen bg-gray-50 py-6 sm:py-10">
        <div class="max-w-page mx-auto px-4 sm:px-6 lg:px-8">
            <div class="mb-6">
                <h1 class="text-2xl sm:text-3xl font-bold text-slate-900">My Properties</h1>
                <p class="mt-1 text-sm text-gray-500">The properties, units and rooms you own, and who is renting them now.</p>
            </div>

            @forelse($places as $row)
                @php
                    $statusClass = match ($row['status']) {
                        'Occupied' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                        'Vacant' => 'bg-amber-50 text-amber-700 border-amber-200',
                        default => 'bg-gray-100 text-gray-600 border-gray-200',
                    };
                @endphp
                <section class="mb-4 overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm" aria-labelledby="place-{{ $row['place']->getKey() }}">
                    <div class="flex flex-wrap items-start justify-between gap-3 border-b border-gray-100 p-5">
                        <div class="min-w-0">
                            <p class="text-xs font-semibold uppercase tracking-wide text-gray-400">{{ $row['type'] }}</p>
                            <h2 id="place-{{ $row['place']->getKey() }}" class="mt-1 text-lg font-bold text-slate-900 [overflow-wrap:anywhere]">{{ $row['name'] }}</h2>
                            <p class="mt-1 text-sm text-gray-500 [overflow-wrap:anywhere]">{{ $row['address'] }}</p>
                        </div>
                        @if($row['status'])
                            <span class="inline-flex items-center rounded-full border px-2.5 py-1 text-xs font-bold {{ $statusClass }}">{{ $row['status'] }}</span>
                        @endif
                    </div>

                    <div class="p-5">
                        <p class="mb-3 text-xs font-semibold uppercase tracking-wide text-gray-400">Current Tenants</p>
                        @if($row['tenancies']->isEmpty())
                            <p class="text-sm text-gray-500">No one is renting this place now.</p>
                        @else
                            <div class="overflow-x-auto">
                                <table class="w-full min-w-[520px] divide-y divide-gray-200 text-left">
                                    <thead class="bg-gray-50">
                                        <tr>
                                            <th scope="col" class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-500">Tenant</th>
                                            <th scope="col" class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-500">Renting</th>
                                            <th scope="col" class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-gray-500">Lease Period</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-100">
                                        @foreach($row['tenancies'] as $tenancy)
                                            <tr>
                                                <td class="px-4 py-3 text-sm font-semibold text-slate-900">{{ $tenancy['tenant'] }}</td>
                                                <td class="px-4 py-3 text-sm text-slate-700">{{ $tenancy['place'] }}</td>
                                                <td class="px-4 py-3 text-sm text-slate-700 whitespace-nowrap">{{ $tenancy['start']?->format('d/m/Y') ?? '—' }} &ndash; {{ $tenancy['end']?->format('d/m/Y') ?? '—' }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                </section>
            @empty
                <div class="rounded-2xl border border-gray-200 bg-white p-10 text-center shadow-sm">
                    <h3 class="text-lg font-bold text-slate-900">No Properties Yet</h3>
                    <p class="mt-1 text-sm text-gray-500">Places your agent records under your name will show here.</p>
                </div>
            @endforelse
        </div>
    </div>
</x-app-layout>
