<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('My Invoices') }}</h2>
    </x-slot>

    @php($portal = app(\App\Services\OwnerPortalService::class))

    <div class="min-h-screen bg-gray-50 py-6 sm:py-10">
        <div class="max-w-page mx-auto px-4 sm:px-6 lg:px-8">
            <div class="mb-6">
                <h1 class="text-2xl sm:text-3xl font-bold text-slate-900">My Invoices</h1>
                <p class="mt-1 text-sm text-gray-500">Invoices billed to you for your properties, units and rooms.</p>
            </div>

            <div class="mb-6 grid gap-4 sm:grid-cols-2 lg:max-w-2xl">
                <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
                    <p class="text-xs font-medium text-gray-400">Outstanding</p>
                    <p class="mt-1 text-2xl font-bold tabular-nums {{ $outstandingCents > 0 ? 'text-red-600' : 'text-slate-900' }}">RM {{ number_format($outstandingCents / 100, 2) }}</p>
                </div>
                <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
                    <x-wallet.balance :cents="$walletCents" class="pl-0" />
                    <p class="mt-1 text-xs text-gray-500">Used to pay new invoices automatically when your agent turns this on.</p>
                </div>
            </div>

            @if($invoices->isEmpty())
                <div class="rounded-2xl border border-gray-200 bg-white p-10 text-center shadow-sm">
                    <h3 class="text-lg font-bold text-slate-900">No Invoices Found</h3>
                    <p class="mt-1 text-sm text-gray-500">Invoices billed to you will show here.</p>
                </div>
            @else
                <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[960px] divide-y divide-gray-200 text-left">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th scope="col" class="px-6 py-4 text-xs font-semibold uppercase tracking-wider text-gray-500">Invoice No</th>
                                    <th scope="col" class="px-6 py-4 text-xs font-semibold uppercase tracking-wider text-gray-500">For</th>
                                    <th scope="col" class="px-6 py-4 text-xs font-semibold uppercase tracking-wider text-gray-500">Items</th>
                                    <th scope="col" class="px-6 py-4 text-xs font-semibold uppercase tracking-wider text-gray-500">Due Date</th>
                                    <th scope="col" class="px-6 py-4 text-xs font-semibold uppercase tracking-wider text-gray-500">Amount</th>
                                    <th scope="col" class="px-6 py-4 text-xs font-semibold uppercase tracking-wider text-gray-500">Status</th>
                                    <th scope="col" class="px-6 py-4 text-xs font-semibold uppercase tracking-wider text-gray-500">Documents</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 bg-white">
                                @foreach($invoices as $invoice)
                                    <tr class="align-top hover:bg-indigo-50/60 transition-colors">
                                        <td class="px-6 py-5 whitespace-nowrap text-sm font-bold text-indigo-600">{{ $invoice->invoice_no }}</td>
                                        <td class="px-6 py-5 text-sm text-slate-700 [overflow-wrap:anywhere]">{{ $portal->placeLabel($invoice->billable) }}</td>
                                        <td class="px-6 py-5 text-sm text-slate-700">
                                            <ul class="space-y-1">
                                                @foreach($invoice->items as $item)
                                                    <li>{{ $item->feeType?->name ?? 'Item' }}@if($item->description) <span class="text-gray-500">({{ $item->description }})</span>@endif</li>
                                                @endforeach
                                            </ul>
                                            @if($invoice->remarks)
                                                <p class="mt-2 text-xs text-gray-500">{{ $invoice->remarks }}</p>
                                            @endif
                                        </td>
                                        <td class="px-6 py-5 whitespace-nowrap text-sm text-slate-700">{{ $invoice->due_date?->format('d/m/Y') ?? '—' }}</td>
                                        <td class="px-6 py-5 whitespace-nowrap text-sm tabular-nums">
                                            <div class="font-bold text-slate-900">Total: RM {{ $invoice->formatted_total }}</div>
                                            <div class="mt-1 text-xs font-semibold text-emerald-600">Paid: RM {{ $invoice->formatted_paid }}</div>
                                            <div class="mt-1 text-xs font-semibold text-red-600">Balance: RM {{ $invoice->formatted_balance }}</div>
                                        </td>
                                        <td class="px-6 py-5 whitespace-nowrap"><x-tenant.invoice-status :invoice="$invoice" /></td>
                                        <td class="px-6 py-5"><x-invoice.documents :invoice="$invoice" /></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                @if($invoices->hasPages())
                    <div class="mt-5">{{ $invoices->links() }}</div>
                @endif
            @endif
        </div>
    </div>
</x-app-layout>
