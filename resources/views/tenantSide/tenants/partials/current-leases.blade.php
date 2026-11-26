@if($activeLeases->count() === 1)
    <a href="{{ route('tenants.leases.show', $activeLeases->sole()) }}"
       class="flex min-h-[68px] min-w-0 items-center gap-3 rounded-xl border border-indigo-100 bg-indigo-50 p-4 text-sm font-semibold text-indigo-700 transition hover:bg-indigo-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600">
        <svg aria-hidden="true" class="h-9 w-9 shrink-0 rounded-lg bg-white p-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="m3 10 9-7 9 7M5 9v11h5v-6h4v6h5V9" />
        </svg>
        <span class="min-w-0 flex-1">Current Leases</span>
        <svg aria-hidden="true" class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m9 5 7 7-7 7" /></svg>
    </a>
@elseif($activeLeases->isNotEmpty())
    <details class="relative min-w-0">
        <summary class="flex min-h-[68px] w-full cursor-pointer list-none items-center gap-3 rounded-xl border border-indigo-100 bg-indigo-50 p-4 text-sm font-semibold text-indigo-700 transition hover:bg-indigo-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600 [&::-webkit-details-marker]:hidden">
            <svg aria-hidden="true" class="h-9 w-9 shrink-0 rounded-lg bg-white p-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="m3 10 9-7 9 7M5 9v11h5v-6h4v6h5V9" />
            </svg>
            <span class="min-w-0 flex-1">Current Leases</span>
            <svg aria-hidden="true" class="h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" /></svg>
        </summary>
        <div class="absolute left-0 top-full z-30 mt-2 max-h-[60vh] w-full overflow-y-auto rounded-xl border border-gray-200 bg-white p-2 shadow-lg md:w-80 md:max-w-[calc(100vw-3rem)]">
            <p class="px-3 py-2 text-sm font-semibold text-gray-600">Choose a lease</p>
            <ul class="space-y-1">
                @foreach($activeLeases as $activeLease)
                    <li>
                        <a href="{{ route('tenants.leases.show', $activeLease) }}" class="block rounded-lg px-3 py-2 text-sm text-indigo-700 hover:bg-indigo-50 focus-visible:bg-indigo-50 [overflow-wrap:anywhere]">
                            <span class="block font-semibold">{{ $activeLease->leasable_name }}</span>
                            <span class="block text-xs text-gray-500">{{ $activeLease->start_date->format('d/m/Y') }} &ndash; {{ $activeLease->end_date->format('d/m/Y') }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    </details>
@else
    <p class="flex min-h-[68px] items-center rounded-xl border border-gray-200 bg-gray-50 p-4 text-sm text-gray-500">You have no current leases.</p>
@endif
