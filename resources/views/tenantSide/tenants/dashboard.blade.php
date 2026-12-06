<x-app-layout>
    <x-slot name="header">
        <h2 class="flex min-w-0 items-center gap-1 text-sm font-semibold leading-tight text-gray-800 sm:text-xl">
            <span class="shrink-0">{{ __('Dashboard - Welcome') }}</span>
            <span class="truncate" title="{{ Auth::user()->name }}">{{ Auth::user()->name }}</span>
        </h2>
    </x-slot>

    <div class="py-6 sm:py-10 bg-gray-50 min-h-screen">
        <div class="max-w-page mx-auto px-4 sm:px-6 lg:px-8" data-complaint-create data-redirect-after-create="true">

            {{-- Show tenant alerts whenever the tenant enters the dashboard. --}}
            @php
                $dashboardAlerts = collect($banners ?? [])
                    ->sortByDesc(fn ($banner) => str_starts_with($banner['message'] ?? '', 'Lease '));
                $showDashboardAlerts = $dashboardAlerts->isNotEmpty();
            @endphp

            @if($showDashboardAlerts)
                <x-modals.confirmation-modal
                    id="tenant-dashboard-alerts"
                    title="Tenancy Reminders"
                    maxWidth="sm:max-w-3xl"
                    :show="true"
                >
                    <div class="max-h-[75vh] overflow-y-auto px-5 py-5 sm:px-8">
                        <p class="mb-4 text-sm text-slate-600">
                            Please review these important updates about your tenancy.
                        </p>

                        <div class="space-y-3">
                            @foreach($dashboardAlerts as $banner)
                                @php
                                    $alertType = $banner['type'] ?? 'info';
                                    $alertStyle = match ($alertType) {
                                        'error', 'danger' => 'border-rose-200 bg-rose-50',
                                        'warning' => 'border-amber-200 bg-amber-50',
                                        'success' => 'border-emerald-200 bg-emerald-50',
                                        default => 'border-indigo-200 bg-indigo-50',
                                    };
                                @endphp
                                <div class="rounded-xl border p-4 {{ $alertStyle }}">
                                    <p class="text-sm leading-6 text-slate-800">{{ $banner['message'] ?? '' }}</p>
                                    @if(!empty($banner['actionLabel']) && !empty($banner['actionUrl']) && $banner['actionUrl'] !== '#')
                                        <a href="{{ $banner['actionUrl'] }}"
                                           class="mt-3 inline-flex items-center text-sm font-semibold text-indigo-700 hover:text-indigo-900 hover:underline">
                                            {{ $banner['actionLabel'] }}
                                            <span aria-hidden="true" class="ml-1">&rarr;</span>
                                        </a>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="flex flex-wrap justify-end gap-3 border-t border-gray-100 bg-gray-50 px-5 py-4 sm:px-8">
                        <button type="button"
                                @click="$dispatch('close-tenant-dashboard-alerts')"
                                class="inline-flex items-center justify-center rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                            Got It
                        </button>
                    </div>
                </x-modals.confirmation-modal>
            @endif

            <div class="mb-6 rounded-2xl border border-gray-100 bg-white p-4 shadow-sm sm:p-5">
                <h2 class="mb-3 text-xs font-semibold uppercase tracking-wide text-gray-500">Quick actions</h2>
                <div class="grid grid-cols-1 items-start gap-3 md:grid-cols-3">
                    <x-form.primary-button type="button" data-open-complaint :disabled="(bool) $creationReason"
                        class="min-h-[68px] w-full !justify-start gap-3 !rounded-xl !p-4 !text-sm !normal-case !tracking-normal">
                        <svg aria-hidden="true" class="mr-3 h-9 w-9 shrink-0 rounded-lg bg-white/20 p-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M8 10h8m-8 4h5m-7 6 3-3h9a2 2 0 0 0 2-2V5a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2Z" />
                        </svg>
                        Make a complain
                    </x-form.primary-button>
                    @include('tenantSide.tenants.partials.current-leases', ['activeLeases' => $activeLeases])
                    <a href="{{ route('tenants.invoices.index') }}"
                       class="flex min-h-[68px] min-w-0 items-center gap-3 rounded-xl border border-emerald-100 bg-emerald-50 p-4 text-emerald-700 transition hover:bg-emerald-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600">
                        <svg aria-hidden="true" class="h-9 w-9 shrink-0 rounded-lg bg-white p-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M9 7h6m-6 4h6m-6 4h3M6 3h12a1 1 0 0 1 1 1v17l-3-2-4 2-4-2-3 2V4a1 1 0 0 1 1-1Z" />
                        </svg>
                        <span class="min-w-0 flex-1 text-sm font-semibold">Unpaid<span class="sr-only"> invoices</span></span>
                        <span class="shrink-0 rounded-lg bg-white px-2.5 py-1 text-sm font-bold tabular-nums">
                            {{ $unpaidCount }}<span class="mx-0.5 text-emerald-700/60" aria-hidden="true">/</span><span class="sr-only"> out of </span>{{ $invoiceTotal }}
                        </span>
                    </a>
                </div>
            </div>
            @if($creationReason)
                <p class="mb-4 text-sm text-amber-800">{{ $creationReason }}</p>
            @endif
            <x-customer-service.create-modal :leases="$activeLeases" :action="route('tenants.customerService.store')" />

            {{-- Section Header --}}
            <div class="mb-4">
                <h2 class="text-lg sm:text-xl font-bold text-slate-900">
                    My Tenancy
                </h2>

                <p class="text-sm text-gray-500 mt-1">
                    Access your lease and billing information.
                </p>
            </div>


            {{-- =========================================================
                MOBILE VERSION
            ========================================================= --}}
            <div class="space-y-4 lg:hidden">

                {{-- My Lease --}}
                <a href="{{ route('tenants.leases.index') }}"
                   class="block bg-white rounded-2xl shadow-sm border border-gray-100
                          p-5 hover:shadow-md hover:border-indigo-200 transition-all">

                    <div class="flex items-center justify-between gap-4">

                        <div class="flex items-center gap-4 min-w-0">

                            <div class="shrink-0 w-12 h-12 rounded-xl bg-indigo-50
                                        flex items-center justify-center">

                                <svg class="w-6 h-6 text-indigo-600"
                                     fill="none"
                                     stroke="currentColor"
                                     viewBox="0 0 24 24">

                                    <path stroke-linecap="round"
                                          stroke-linejoin="round"
                                          stroke-width="2"
                                          d="M9 12h6m-6 4h6m2 5H7a2 2 0
                                             01-2-2V5a2 2 0 012-2h5.586
                                             a1 1 0 01.707.293l5.414
                                             5.414a1 1 0 01.293.707V19
                                             a2 2 0 01-2 2z" />
                                </svg>

                            </div>

                            <div class="min-w-0">
                                <h3 class="text-lg font-bold text-gray-900">
                                    My Lease
                                </h3>

                                <p class="text-sm text-gray-500 mt-1">
                                    View your lease details and agreement.
                                </p>
                            </div>

                        </div>

                        <div class="shrink-0 text-indigo-600">
                            <svg class="w-5 h-5"
                                 fill="none"
                                 stroke="currentColor"
                                 viewBox="0 0 24 24">

                                <path stroke-linecap="round"
                                      stroke-linejoin="round"
                                      stroke-width="2"
                                      d="M9 5l7 7-7 7" />
                            </svg>
                        </div>

                    </div>

                </a>


                {{-- My Invoices --}}
                <a href="{{ route('tenants.invoices.index') }}"
                   class="block bg-white rounded-2xl shadow-sm border border-gray-100
                          p-5 hover:shadow-md hover:border-emerald-200 transition-all">

                    <div class="flex items-center justify-between gap-4">

                        <div class="flex items-center gap-4 min-w-0">

                            <div class="shrink-0 w-12 h-12 rounded-xl bg-emerald-50
                                        flex items-center justify-center">

                                <svg class="w-6 h-6 text-emerald-600"
                                     fill="none"
                                     stroke="currentColor"
                                     viewBox="0 0 24 24">

                                    <path stroke-linecap="round"
                                          stroke-linejoin="round"
                                          stroke-width="2"
                                          d="M9 14l2 2 4-4m5-4V6
                                             a2 2 0 00-2-2H6a2 2 0
                                             00-2 2v12a2 2 0 002 2h12
                                             a2 2 0 002-2V8z" />
                                </svg>

                            </div>

                            <div class="min-w-0">
                                <h3 class="text-lg font-bold text-gray-900">
                                    My Invoices
                                </h3>

                                <p class="text-sm text-gray-500 mt-1">
                                    View invoices, payments and receipts.
                                </p>
                            </div>

                        </div>

                        <div class="shrink-0 text-emerald-600">
                            <svg class="w-5 h-5"
                                 fill="none"
                                 stroke="currentColor"
                                 viewBox="0 0 24 24">

                                <path stroke-linecap="round"
                                      stroke-linejoin="round"
                                      stroke-width="2"
                                      d="M9 5l7 7-7 7" />
                            </svg>
                        </div>

                    </div>

                </a>

            </div>


            {{-- =========================================================
                DESKTOP VERSION
            ========================================================= --}}
            <div class="hidden lg:grid lg:grid-cols-2 gap-6">

                {{-- My Lease --}}
                <a href="{{ route('tenants.leases.index') }}"
                   class="group bg-white rounded-xl shadow-sm border border-gray-200
                          p-6 hover:shadow-md hover:border-indigo-300 transition-all">

                    <div class="flex items-start justify-between gap-6">

                        <div class="flex items-start gap-4">

                            <div class="w-14 h-14 rounded-xl bg-indigo-50
                                        flex items-center justify-center
                                        group-hover:bg-indigo-100 transition-colors">

                                <svg class="w-7 h-7 text-indigo-600"
                                     fill="none"
                                     stroke="currentColor"
                                     viewBox="0 0 24 24">

                                    <path stroke-linecap="round"
                                          stroke-linejoin="round"
                                          stroke-width="2"
                                          d="M9 12h6m-6 4h6m2 5H7a2 2 0
                                             01-2-2V5a2 2 0 012-2h5.586
                                             a1 1 0 01.707.293l5.414
                                             5.414a1 1 0 01.293.707V19
                                             a2 2 0 01-2 2z" />
                                </svg>

                            </div>

                            <div>
                                <p class="text-xs font-bold uppercase tracking-wider text-gray-400">
                                    Lease
                                </p>

                                <h3 class="text-xl font-bold text-slate-900 mt-1">
                                    My Lease
                                </h3>

                                <p class="text-sm text-gray-500 mt-2 max-w-sm">
                                    View your current lease, tenancy period,
                                    rental information and agreement details.
                                </p>
                            </div>

                        </div>

                        <div class="text-indigo-600 group-hover:translate-x-1 transition-transform mt-1">
                            <svg class="w-6 h-6"
                                 fill="none"
                                 stroke="currentColor"
                                 viewBox="0 0 24 24">

                                <path stroke-linecap="round"
                                      stroke-linejoin="round"
                                      stroke-width="2"
                                      d="M9 5l7 7-7 7" />
                            </svg>
                        </div>

                    </div>

                    <div class="mt-6 pt-4 border-t border-gray-100">
                        <span class="inline-flex items-center text-sm font-semibold text-indigo-600">
                            View Lease Details

                            <svg class="w-4 h-4 ml-1.5"
                                 fill="none"
                                 stroke="currentColor"
                                 viewBox="0 0 24 24">

                                <path stroke-linecap="round"
                                      stroke-linejoin="round"
                                      stroke-width="2"
                                      d="M9 5l7 7-7 7" />
                            </svg>
                        </span>
                    </div>

                </a>


                {{-- My Invoices --}}
                <a href="{{ route('tenants.invoices.index') }}"
                   class="group bg-white rounded-xl shadow-sm border border-gray-200
                          p-6 hover:shadow-md hover:border-emerald-300 transition-all">

                    <div class="flex items-start justify-between gap-6">

                        <div class="flex items-start gap-4">

                            <div class="w-14 h-14 rounded-xl bg-emerald-50
                                        flex items-center justify-center
                                        group-hover:bg-emerald-100 transition-colors">

                                <svg class="w-7 h-7 text-emerald-600"
                                     fill="none"
                                     stroke="currentColor"
                                     viewBox="0 0 24 24">

                                    <path stroke-linecap="round"
                                          stroke-linejoin="round"
                                          stroke-width="2"
                                          d="M9 14l2 2 4-4m5-4V6
                                             a2 2 0 00-2-2H6a2 2 0
                                             00-2 2v12a2 2 0 002 2h12
                                             a2 2 0 002-2V8z" />
                                </svg>

                            </div>

                            <div>
                                <p class="text-xs font-bold uppercase tracking-wider text-gray-400">
                                    Billing
                                </p>

                                <h3 class="text-xl font-bold text-slate-900 mt-1">
                                    My Invoices
                                </h3>

                                <p class="text-sm text-gray-500 mt-2 max-w-sm">
                                    View invoice details, payment records
                                    and receipts related to your lease.
                                </p>
                            </div>

                        </div>

                        <div class="text-emerald-600 group-hover:translate-x-1 transition-transform mt-1">
                            <svg class="w-6 h-6"
                                 fill="none"
                                 stroke="currentColor"
                                 viewBox="0 0 24 24">

                                <path stroke-linecap="round"
                                      stroke-linejoin="round"
                                      stroke-width="2"
                                      d="M9 5l7 7-7 7" />
                            </svg>
                        </div>

                    </div>

                    <div class="mt-6 pt-4 border-t border-gray-100">
                        <span class="inline-flex items-center text-sm font-semibold text-emerald-600">
                            View Invoices

                            <svg class="w-4 h-4 ml-1.5"
                                 fill="none"
                                 stroke="currentColor"
                                 viewBox="0 0 24 24">

                                <path stroke-linecap="round"
                                      stroke-linejoin="round"
                                      stroke-width="2"
                                      d="M9 5l7 7-7 7" />
                            </svg>
                        </span>
                    </div>

                </a>

            </div>

        </div>
    </div>
</x-app-layout>
