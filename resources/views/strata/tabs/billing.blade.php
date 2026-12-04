<div class="space-y-6">
    <div class="bg-white rounded-xl shadow-lg border border-gray-100 p-6">
        <h2 class="text-lg font-semibold text-slate-900">Monthly billing</h2>
        <p class="mt-1 text-sm text-gray-500">Preview the month first. Nothing is created until you confirm, and a month is never billed twice.</p>
        <form method="GET" action="{{ route('admin.strata.show', $scheme) }}" class="mt-4 flex flex-wrap items-end gap-3">
            <input type="hidden" name="tab" value="billing">
            <div class="w-48">
                <x-form.input-label for="month" value="Billing month" />
                <x-form.date-input id="month" name="month" mode="month" :value="$month" />
            </div>
            <x-form.secondary-button type="submit">Preview</x-form.secondary-button>
        </form>
    </div>

    @if ($preview)
        @php $money = fn ($c) => number_format($c / 100, 2); @endphp
        <div class="bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden">
            <div class="flex flex-col gap-3 border-b border-gray-100 p-5 md:flex-row md:items-center md:justify-between">
                <div class="flex flex-wrap gap-2 text-xs font-semibold">
                    <span class="rounded-full bg-indigo-50 px-2.5 py-0.5 text-indigo-700">To bill: {{ $preview['totals']['new'] }} · RM {{ $money($preview['totals']['amount_cents']) }}</span>
                    <span class="rounded-full bg-gray-100 px-2.5 py-0.5 text-gray-700">Already billed: {{ $preview['totals']['billed'] }}</span>
                    <span class="rounded-full bg-amber-50 px-2.5 py-0.5 text-amber-700">Skipped: {{ $preview['totals']['skipped'] }}</span>
                </div>
                @if ($preview['totals']['new'] > 0)
                    @canany(['super-admin', 'strata.generate billing'])
                        <x-form.form action="{{ route('admin.strata.billing.generate', $scheme) }}" method="POST" :autofocus="false">
                            <input type="hidden" name="month" value="{{ $preview['period'] }}">
                            <input type="hidden" name="digest" value="{{ $preview['digest'] }}">
                            <x-form.primary-button loading="loading">Generate {{ $preview['totals']['new'] }} invoice(s)</x-form.primary-button>
                        </x-form.form>
                    @endcanany
                @endif
            </div>
            <div class="overflow-x-auto max-h-[70vh]">
                <table class="w-full min-w-[900px] divide-y divide-gray-200 text-left">
                    <thead class="bg-gray-50 sticky top-0"><tr>
                        <x-table.th name="Unit" /><x-table.th name="Bill To" /><x-table.th name="Charges" /><x-table.th name="Total" /><x-table.th name="Status" />
                    </tr></thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($preview['rows'] as $row)
                            <tr>
                                <td class="px-6 py-3 text-sm font-semibold">{{ $row['unit'] }}<div class="text-xs font-normal text-gray-500">{{ $row['account_no'] }}</div></td>
                                <td class="px-6 py-3 text-sm">{{ $row['bill_to'] }}</td>
                                <td class="px-6 py-3 text-sm text-gray-600">
                                    @foreach ($row['items'] as $item)<div>{{ $item['description'] }}: RM {{ $money($item['amount_cents']) }}</div>@endforeach
                                </td>
                                <td class="px-6 py-3 text-sm font-semibold tabular-nums">{{ $row['total_cents'] ? 'RM '.$money($row['total_cents']) : '—' }}</td>
                                <td class="px-6 py-3 text-sm">
                                    <span @class(['rounded-full px-2 py-0.5 text-xs font-semibold',
                                        'bg-indigo-50 text-indigo-700' => $row['status'] === 'new', 'bg-gray-100 text-gray-700' => $row['status'] === 'billed',
                                        'bg-amber-50 text-amber-700' => $row['status'] === 'skipped'])>{{ ['new' => 'To bill', 'billed' => 'Billed', 'skipped' => 'Skipped'][$row['status']] }}</span>
                                    @if ($row['note'])<div class="mt-1 text-xs text-gray-500">{{ $row['note'] }}</div>@endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
