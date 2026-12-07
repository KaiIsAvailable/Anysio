<x-app-layout>
    <x-slot name="header">
        <h2 class="flex min-w-0 items-center gap-1 text-sm font-semibold leading-tight text-gray-800 sm:text-xl">
            <span class="shrink-0">{{ __('Dashboard - Welcome') }}</span>
            <span class="truncate" title="{{ Auth::user()->name }}">{{ Auth::user()->name }}</span>
        </h2>
    </x-slot>

    @php
        $rm = fn (int $cents) => 'RM '.number_format($cents / 100, 2);
        $alertStyle = fn (string $level) => match ($level) {
            'danger' => ['box' => 'border-rose-200 bg-rose-50', 'dot' => 'bg-rose-500', 'label' => 'Action needed'],
            'warning' => ['box' => 'border-amber-200 bg-amber-50', 'dot' => 'bg-amber-500', 'label' => 'Due soon'],
            default => ['box' => 'border-indigo-200 bg-indigo-50', 'dot' => 'bg-indigo-500', 'label' => 'For your information'],
        };
    @endphp

    <div class="min-h-screen bg-gray-50 py-6 sm:py-10">
        <div class="max-w-page mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            {{-- Headline numbers --}}
            <section aria-label="Summary" class="grid grid-cols-2 gap-4 lg:grid-cols-4">
                <a href="{{ route('owner-portal.invoices') }}" class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm transition hover:border-indigo-300 focus-visible:outline focus-visible:outline-2 focus-visible:outline-indigo-600">
                    <p class="text-xs font-semibold uppercase tracking-wide text-gray-400">To Pay</p>
                    <p class="mt-2 text-2xl font-bold tabular-nums {{ $outstandingCents > 0 ? 'text-rose-600' : 'text-emerald-600' }}">{{ $rm($outstandingCents) }}</p>
                    <p class="mt-1 text-xs text-gray-500">{{ $outstandingCents > 0 ? 'Unpaid on your invoices' : 'All invoices are paid' }}</p>
                </a>
                <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
                    <p class="text-xs font-semibold uppercase tracking-wide text-gray-400">Wallet Balance</p>
                    <p class="mt-2 text-2xl font-bold tabular-nums text-slate-900">{{ $rm($walletCents) }}</p>
                    <p class="mt-1 text-xs text-gray-500">Credit kept for your next invoices</p>
                </div>
                <a href="{{ route('owner-portal.properties') }}" class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm transition hover:border-indigo-300 focus-visible:outline focus-visible:outline-2 focus-visible:outline-indigo-600">
                    <p class="text-xs font-semibold uppercase tracking-wide text-gray-400">My Places</p>
                    <p class="mt-2 text-2xl font-bold tabular-nums text-slate-900">{{ $placeCount }}</p>
                    <p class="mt-1 text-xs text-gray-500">Properties, units and rooms you own</p>
                </a>
                <a href="{{ route('owner-portal.properties') }}" class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm transition hover:border-indigo-300 focus-visible:outline focus-visible:outline-2 focus-visible:outline-indigo-600">
                    <p class="text-xs font-semibold uppercase tracking-wide text-gray-400">Rented Out</p>
                    <p class="mt-2 text-2xl font-bold tabular-nums text-slate-900">{{ $rentedCount }} <span class="text-base font-semibold text-gray-400">/ {{ $placeCount }}</span></p>
                    <p class="mt-1 text-xs text-gray-500">{{ $vacantCount > 0 ? $vacantCount.' without a tenant' : 'Every place has a tenant' }}</p>
                </a>
            </section>

            <div class="grid gap-6 lg:grid-cols-3">
                {{-- Important messages --}}
                <section class="lg:col-span-2 rounded-2xl border border-gray-200 bg-white p-5 shadow-sm" aria-labelledby="owner-messages">
                    <h3 id="owner-messages" class="text-lg font-bold text-slate-900">Important Messages</h3>
                    @if(empty($alerts))
                        <div class="mt-4 rounded-xl border border-emerald-200 bg-emerald-50 p-4">
                            <p class="text-sm font-semibold text-emerald-800">You're all set.</p>
                            <p class="mt-1 text-sm text-emerald-700">No overdue bills, no leases ending soon and every place has a tenant.</p>
                        </div>
                    @else
                        <ul class="mt-4 space-y-3">
                            @foreach($alerts as $alert)
                                @php($style = $alertStyle($alert['level']))
                                <li class="rounded-xl border p-4 {{ $style['box'] }}">
                                    <div class="flex items-start gap-3">
                                        <span class="mt-1.5 h-2.5 w-2.5 shrink-0 rounded-full {{ $style['dot'] }}" aria-hidden="true"></span>
                                        <div class="min-w-0">
                                            <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">{{ $style['label'] }}</p>
                                            <p class="mt-0.5 text-sm font-bold text-slate-900 [overflow-wrap:anywhere]">{{ $alert['title'] }}</p>
                                            <p class="mt-1 text-sm text-slate-700 [overflow-wrap:anywhere]">{{ $alert['detail'] }}</p>
                                            @if($alert['url'])
                                                <a href="{{ $alert['url'] }}" class="mt-2 inline-flex items-center text-sm font-semibold text-indigo-700 hover:text-indigo-900 hover:underline">
                                                    {{ $alert['action'] }}<span aria-hidden="true" class="ml-1">&rarr;</span>
                                                </a>
                                            @endif
                                        </div>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>

                {{-- Next bill --}}
                <section class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm" aria-labelledby="owner-next-bill">
                    <h3 id="owner-next-bill" class="text-lg font-bold text-slate-900">Next Bill</h3>
                    @if($nextInvoice)
                        <p class="mt-4 text-sm font-bold text-indigo-600">{{ $nextInvoice->invoice_no }}</p>
                        <p class="mt-1 text-sm text-slate-700 [overflow-wrap:anywhere]">{{ app(\App\Services\OwnerPortalService::class)->placeLabel($nextInvoice->billable) }}</p>
                        <dl class="mt-4 space-y-2 text-sm">
                            <div class="flex justify-between gap-4"><dt class="text-gray-500">Due Date</dt><dd class="font-semibold text-slate-900">{{ $nextInvoice->due_date?->format('d/m/Y') ?? '—' }}</dd></div>
                            <div class="flex justify-between gap-4"><dt class="text-gray-500">To Pay</dt><dd class="font-bold tabular-nums text-rose-600">RM {{ $nextInvoice->formatted_balance }}</dd></div>
                        </dl>
                        <x-tenant.invoice-status :invoice="$nextInvoice" class="mt-3" />
                        <a href="{{ route('owner-portal.invoices') }}" class="mt-4 inline-flex items-center text-sm font-semibold text-indigo-700 hover:text-indigo-900 hover:underline">
                            View all invoices<span aria-hidden="true" class="ml-1">&rarr;</span>
                        </a>
                    @else
                        <p class="mt-4 text-sm text-gray-500">You have nothing to pay right now.</p>
                    @endif
                </section>
            </div>
        </div>
    </div>
</x-app-layout>
