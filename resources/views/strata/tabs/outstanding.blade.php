@php
    use App\Services\Strata\StrataStatementService;
    $money = fn ($c) => number_format($c / 100, 2);
    $canStatement = Gate::any(['super-admin', 'strata.view statement']);
@endphp
<div class="bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden">
    <div class="border-b border-gray-100 p-5 flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
        <form method="GET" action="{{ route('admin.strata.show', $scheme) }}" class="flex flex-wrap items-end gap-2" role="search">
            <input type="hidden" name="tab" value="outstanding">
            <label for="strata-search" class="sr-only">Search units</label>
            <x-form.text-input id="strata-search" type="search" name="search" :value="request('search')" placeholder="Unit, block, owner or account no" class="md:w-72" />
            <x-form.secondary-button type="submit">Search</x-form.secondary-button>
            @if (request()->filled('search'))<a href="{{ route('admin.strata.show', [$scheme, 'tab' => 'outstanding']) }}" class="text-sm text-gray-500 hover:text-indigo-700">Reset</a>@endif
        </form>
        <span class="rounded-full bg-indigo-50 px-2.5 py-0.5 text-xs font-semibold text-indigo-700">Total balance: RM {{ $money($outstanding['totals']['balance_cents']) }}</span>
    </div>
    <div class="overflow-x-auto max-h-[70vh]">
        <table class="w-full min-w-[1100px] divide-y divide-gray-200 text-left">
            <thead class="bg-gray-50 sticky top-0"><tr>
                <x-table.th name="Unit" /><x-table.th name="Owner(s)" />
                @foreach (StrataStatementService::AGEING_BUCKETS as $label)<x-table.th :name="$label" />@endforeach
                <x-table.th name="Prepayment" /><x-table.th name="Balance" />
            </tr></thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($outstanding['rows'] as $row)
                    <tr class="hover:bg-indigo-50">
                        <td class="px-6 py-3 text-sm font-semibold">
                            @if ($canStatement)<a href="{{ route('admin.strata.accounts.show', $row['account']) }}" class="text-indigo-600 hover:text-indigo-900">{{ $row['account']->label() }}</a>@else{{ $row['account']->label() }}@endif
                            <div class="text-xs font-normal text-gray-500">{{ $row['account']->account_no }}</div>
                        </td>
                        <td class="px-6 py-3 text-sm">{{ $row['account']->billToName() }}</td>
                        @foreach (array_keys(StrataStatementService::AGEING_BUCKETS) as $bucket)
                            <td class="px-6 py-3 text-sm tabular-nums {{ $row['ageing'][$bucket] ? 'text-slate-900' : 'text-gray-300' }}">{{ $money($row['ageing'][$bucket]) }}</td>
                        @endforeach
                        <td class="px-6 py-3 text-sm tabular-nums {{ $row['ageing']['prepayment'] ? 'text-green-700' : 'text-gray-300' }}">{{ $money($row['ageing']['prepayment']) }}</td>
                        <td class="px-6 py-3 text-sm font-semibold tabular-nums {{ $row['balance_cents'] > 0 ? 'text-red-600' : 'text-slate-900' }}">{{ $money($row['balance_cents']) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="px-6 py-10 text-center text-sm text-gray-500">No units found.</td></tr>
                @endforelse
            </tbody>
            <tfoot class="bg-gray-50 font-semibold"><tr>
                <td class="px-6 py-3 text-sm" colspan="2">Total</td>
                @foreach (array_keys(StrataStatementService::AGEING_BUCKETS) as $bucket)<td class="px-6 py-3 text-sm tabular-nums">{{ $money($outstanding['totals'][$bucket]) }}</td>@endforeach
                <td class="px-6 py-3 text-sm tabular-nums">{{ $money($outstanding['totals']['prepayment']) }}</td>
                <td class="px-6 py-3 text-sm tabular-nums">{{ $money($outstanding['totals']['balance_cents']) }}</td>
            </tr></tfoot>
        </table>
    </div>
</div>
