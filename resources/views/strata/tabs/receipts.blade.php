<div class="bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden">
    <div class="border-b border-gray-100 p-5 flex flex-col gap-2 md:flex-row md:items-center md:justify-between">
        <form method="GET" action="{{ route('admin.strata.show', $scheme) }}" class="flex flex-wrap items-end gap-2" role="search">
            <input type="hidden" name="tab" value="receipts">
            <label for="strata-search" class="sr-only">Search receipts</label>
            <x-form.text-input id="strata-search" type="search" name="search" :value="request('search')" placeholder="Receipt no, payer or reference" class="md:w-72" />
            <x-form.secondary-button type="submit">Search</x-form.secondary-button>
            @if (request()->filled('search'))<a href="{{ route('admin.strata.show', [$scheme, 'tab' => 'receipts']) }}" class="text-sm text-gray-500 hover:text-indigo-700">Reset</a>@endif
        </form>
        <p class="text-sm text-gray-500">To record a payment, open the unit from Outstanding.</p>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full min-w-[900px] divide-y divide-gray-200 text-left">
            <thead class="bg-gray-50"><tr>
                <x-table.th name="Receipt" /><x-table.th name="Unit" /><x-table.th name="Received From" /><x-table.th name="Date" /><x-table.th name="Amount" /><x-table.th name="Prepayment Left" /><x-table.th name="Status" />
            </tr></thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($receipts as $receipt)
                    <tr class="hover:bg-indigo-50">
                        <td class="px-6 py-3 text-sm">
                            <a href="{{ route('admin.strata.receipts.show', $receipt) }}" class="font-semibold text-indigo-600 hover:text-indigo-900">{{ $receipt->receipt_no }}</a>
                            <div class="text-xs text-gray-500">{{ \App\Models\Strata\StrataReceipt::METHODS[$receipt->method] ?? $receipt->method }}@if($receipt->reference) · {{ $receipt->reference }}@endif</div>
                        </td>
                        <td class="px-6 py-3 text-sm"><a href="{{ route('admin.strata.accounts.show', $receipt->unit_account_id) }}" class="hover:text-indigo-700">{{ $receipt->unitAccount?->label() }}</a></td>
                        <td class="px-6 py-3 text-sm">{{ $receipt->received_from }}</td>
                        <td class="px-6 py-3 text-sm">{{ $receipt->received_on->format('d/m/Y') }}</td>
                        <td class="px-6 py-3 text-sm font-semibold tabular-nums">RM {{ number_format($receipt->amount_cents / 100, 2) }}</td>
                        <td class="px-6 py-3 text-sm tabular-nums">RM {{ number_format($receipt->unallocated_cents / 100, 2) }}</td>
                        <td class="px-6 py-3 text-sm">@include('strata.partials.status', ['status' => $receipt->status])</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-6 py-10 text-center text-sm text-gray-500">No receipts found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-4">{{ $receipts->links() }}</div>
</div>
