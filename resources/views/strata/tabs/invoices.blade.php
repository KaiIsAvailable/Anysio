<div class="bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden">
    <div class="border-b border-gray-100 p-5">
        <form method="GET" action="{{ route('admin.strata.show', $scheme) }}" class="flex flex-wrap items-end gap-2" role="search">
            <input type="hidden" name="tab" value="invoices">
            <label for="strata-search" class="sr-only">Search invoices</label>
            <x-form.text-input id="strata-search" type="search" name="search" :value="request('search')" placeholder="Invoice no or owner" class="md:w-72" />
            <label for="strata-status" class="sr-only">Status</label>
            <select id="strata-status" name="status" class="h-[38px] rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                <option value="">All statuses</option>
                @foreach (['issued' => 'Unpaid', 'partial' => 'Partial', 'paid' => 'Paid', 'void' => 'Void'] as $value => $label)
                    <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <x-form.secondary-button type="submit">Search</x-form.secondary-button>
            @if (request()->hasAny(['search', 'status']))<a href="{{ route('admin.strata.show', [$scheme, 'tab' => 'invoices']) }}" class="text-sm text-gray-500 hover:text-indigo-700">Reset</a>@endif
        </form>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full min-w-[900px] divide-y divide-gray-200 text-left">
            <thead class="bg-gray-50"><tr>
                <x-table.th name="Invoice" /><x-table.th name="Unit" /><x-table.th name="Bill To" /><x-table.th name="Due" /><x-table.th name="Total" /><x-table.th name="Balance" /><x-table.th name="Status" />
            </tr></thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($invoices as $invoice)
                    <tr class="hover:bg-indigo-50">
                        <td class="px-6 py-3 text-sm">
                            <a href="{{ route('admin.strata.invoices.show', $invoice) }}" class="font-semibold text-indigo-600 hover:text-indigo-900">{{ $invoice->invoice_no }}</a>
                            <div class="text-xs text-gray-500">{{ $invoice->type === 'opening_balance' ? 'Opening balance' : $invoice->period->format('m/Y') }}</div>
                        </td>
                        <td class="px-6 py-3 text-sm"><a href="{{ route('admin.strata.accounts.show', $invoice->unit_account_id) }}" class="hover:text-indigo-700">{{ $invoice->unitAccount?->label() }}</a></td>
                        <td class="px-6 py-3 text-sm">{{ $invoice->bill_to_name }}</td>
                        <td class="px-6 py-3 text-sm">{{ $invoice->due_date->format('d/m/Y') }}</td>
                        <td class="px-6 py-3 text-sm tabular-nums">RM {{ number_format($invoice->total_cents / 100, 2) }}</td>
                        <td class="px-6 py-3 text-sm font-semibold tabular-nums">RM {{ number_format($invoice->balance_cents / 100, 2) }}</td>
                        <td class="px-6 py-3 text-sm">@include('strata.partials.status', ['status' => $invoice->status])</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-6 py-10 text-center text-sm text-gray-500">No invoices found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-4">{{ $invoices->links() }}</div>
</div>
