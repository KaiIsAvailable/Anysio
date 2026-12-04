@php
    use App\Models\Strata\StrataReceipt;
    $money = fn ($c) => number_format($c / 100, 2);
@endphp
<x-app-layout>
    <div class="py-12 bg-gray-50 min-h-screen">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            <div class="flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
                <div>
                    <a href="{{ route('admin.strata.show', [$account->scheme, 'tab' => 'outstanding']) }}" class="mb-3 inline-flex items-center text-indigo-600 hover:text-indigo-900 text-sm font-medium">
                        <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>
                        Back to {{ $account->scheme->name }}
                    </a>
                    <h1 class="text-3xl font-bold text-slate-900 tracking-tight">Unit {{ $account->label() }}</h1>
                    <p class="mt-2 text-sm text-gray-500">{{ $account->billToName() }}@if($account->account_no) · Account {{ $account->account_no }}@endif</p>
                </div>
                <div class="text-right">
                    <div class="text-xs uppercase text-gray-500">Balance</div>
                    <div @class(['text-2xl font-bold tabular-nums', 'text-red-600' => $statement['closing_cents'] > 0, 'text-green-700' => $statement['closing_cents'] < 0])>
                        RM {{ $money(abs($statement['closing_cents'])) }}{{ $statement['closing_cents'] < 0 ? ' CR' : '' }}</div>
                </div>
            </div>

            <div class="grid gap-6 lg:grid-cols-3">
                <div class="lg:col-span-2 bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden">
                    <div class="flex flex-col gap-3 border-b border-gray-100 p-5 md:flex-row md:items-end md:justify-between">
                        <form method="GET" class="flex flex-wrap items-end gap-2">
                            <div class="w-40"><x-form.input-label for="from" value="From" /><x-form.date-input id="from" name="from" :value="$from" /></div>
                            <div class="w-40"><x-form.input-label for="to" value="To" /><x-form.date-input id="to" name="to" :value="$to" /></div>
                            <x-form.secondary-button type="submit">Show</x-form.secondary-button>
                        </form>
                        <a href="{{ request()->fullUrlWithQuery(['print' => 1, 'from' => $from, 'to' => $to]) }}" target="_blank" rel="noopener" class="text-sm font-medium text-indigo-600 hover:text-indigo-900">Print statement</a>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[640px] divide-y divide-gray-200 text-left">
                            <thead class="bg-gray-50"><tr><x-table.th name="Date" /><x-table.th name="Document" /><x-table.th name="Description" /><x-table.th name="Debit" /><x-table.th name="Credit" /><x-table.th name="Balance" /></tr></thead>
                            <tbody class="divide-y divide-gray-100">
                                <tr class="bg-gray-50/60"><td class="px-6 py-2 text-sm">{{ \Carbon\Carbon::parse($from)->format('d/m/Y') }}</td><td></td><td class="px-6 py-2 text-sm font-medium">Opening balance</td><td></td><td></td><td class="px-6 py-2 text-sm font-semibold tabular-nums">{{ $money($statement['opening_cents']) }}</td></tr>
                                @forelse ($statement['entries'] as $entry)
                                    @php $docRoute = in_array($entry->document_type, ['invoice', 'invoice_void'], true) ? route('admin.strata.invoices.show', $entry->document_id) : route('admin.strata.receipts.show', $entry->document_id); @endphp
                                    <tr>
                                        <td class="px-6 py-2 text-sm">{{ $entry->entry_date->format('d/m/Y') }}</td>
                                        <td class="px-6 py-2 text-sm"><a href="{{ $docRoute }}" class="text-indigo-600 hover:text-indigo-900">{{ $entry->document_no }}</a></td>
                                        <td class="px-6 py-2 text-sm">{{ $entry->description }}</td>
                                        <td class="px-6 py-2 text-sm tabular-nums">{{ $entry->debit_cents ? $money($entry->debit_cents) : '' }}</td>
                                        <td class="px-6 py-2 text-sm tabular-nums">{{ $entry->credit_cents ? $money($entry->credit_cents) : '' }}</td>
                                        <td class="px-6 py-2 text-sm tabular-nums">{{ $money($entry->running_cents) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="px-6 py-6 text-center text-sm text-gray-500">No transactions in this period.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="space-y-6">
                    <div class="bg-white rounded-xl shadow-lg border border-gray-100 p-5">
                        <h2 class="text-sm font-semibold uppercase text-gray-700">Ageing as at {{ \Carbon\Carbon::parse($to)->format('d/m/Y') }}</h2>
                        <dl class="mt-3 space-y-1 text-sm">
                            @foreach (\App\Services\Strata\StrataStatementService::AGEING_BUCKETS as $key => $label)
                                <div class="flex justify-between"><dt class="text-gray-500">{{ $label }}</dt><dd class="tabular-nums">{{ $money($statement['ageing'][$key]) }}</dd></div>
                            @endforeach
                            <div class="flex justify-between border-t border-gray-100 pt-1"><dt class="text-gray-500">Prepayment</dt><dd class="tabular-nums text-green-700">{{ $money($statement['ageing']['prepayment']) }}</dd></div>
                        </dl>
                    </div>

                    @canany(['super-admin', 'strata.record receipt'])
                        <div class="bg-white rounded-xl shadow-lg border border-gray-100 p-5">
                            <h2 class="text-sm font-semibold uppercase text-gray-700">Record official receipt</h2>
                            <x-form.form action="{{ route('admin.strata.receipts.store', $account) }}" method="POST" :autofocus="false" class="mt-4 space-y-3">
                                <div><x-form.input-label for="amount" value="Amount (RM)" :required="true" /><x-form.text-input id="amount" name="amount" type="number" step="0.01" min="0.01" :value="old('amount')" required /></div>
                                <div><x-form.input-label for="received_on" value="Date received" :required="true" /><x-form.date-input id="received_on" name="received_on" :value="old('received_on', now()->toDateString())" :max-date="now()->toDateString()" /></div>
                                <div><x-form.input-label for="method" value="Method" :required="true" /><x-form.input-select id="method" name="method" :options="StrataReceipt::METHODS" :value="old('method', 'bank_transfer')" /></div>
                                <div><x-form.input-label for="reference" value="Reference" /><x-form.text-input id="reference" name="reference" :value="old('reference')" maxlength="100" /></div>
                                <div><x-form.input-label for="received_from" value="Received from" /><x-form.text-input id="received_from" name="received_from" :value="old('received_from', $account->billToName())" maxlength="255" /></div>
                                @if ($openInvoices->isNotEmpty())
                                    <fieldset>
                                        <legend class="block uppercase font-medium text-sm text-gray-700">Knock off</legend>
                                        <p class="text-xs text-gray-500">Leave all unticked to pay the oldest bills first. Any amount left over is kept as prepayment.</p>
                                        <div class="mt-2 max-h-48 space-y-1 overflow-y-auto">
                                            @foreach ($openInvoices as $invoice)
                                                <label class="flex items-center gap-2 text-sm">
                                                    <input type="checkbox" name="invoice_ids[]" value="{{ $invoice->id }}" @checked(in_array($invoice->id, old('invoice_ids', []), true)) class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                                                    <span class="flex-1">{{ $invoice->invoice_no }} · due {{ $invoice->due_date->format('d/m/Y') }}</span>
                                                    <span class="tabular-nums">{{ $money($invoice->balance_cents) }}</span>
                                                </label>
                                            @endforeach
                                        </div>
                                    </fieldset>
                                @endif
                                <div><x-form.input-label for="remarks" value="Remarks" /><x-form.textarea id="remarks" name="remarks" rows="2" maxlength="500">{{ old('remarks') }}</x-form.textarea></div>
                                <div class="flex justify-end"><x-form.primary-button loading="loading">Record receipt</x-form.primary-button></div>
                            </x-form.form>
                        </div>
                    @endcanany
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
