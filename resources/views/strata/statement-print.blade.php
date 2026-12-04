@php $scheme = $account->scheme; $money = fn ($c) => number_format($c / 100, 2); @endphp
@extends('strata.layouts.document')
@section('title', 'Statement '.$account->label())
@section('doc-title')
    <h2>STATEMENT OF ACCOUNT</h2>
    <div>{{ \Carbon\Carbon::parse($from)->format('d/m/Y') }} – {{ \Carbon\Carbon::parse($to)->format('d/m/Y') }}</div>
@endsection
@section('content')
    <div class="meta">
        <div><div class="muted">Owner</div><strong>{{ $account->billToName() }}</strong><div>Unit {{ $account->label() }}@if($account->account_no) · Account {{ $account->account_no }}@endif</div></div>
        <div style="text-align:right"><div class="muted">Balance as at {{ \Carbon\Carbon::parse($to)->format('d/m/Y') }}</div><strong style="font-size:20px">RM {{ $money(abs($statement['closing_cents'])) }}{{ $statement['closing_cents'] < 0 ? ' CR' : '' }}</strong></div>
    </div>
    <table>
        <thead><tr><th>Date</th><th>Document</th><th>Description</th><th class="num">Debit</th><th class="num">Credit</th><th class="num">Balance</th></tr></thead>
        <tbody>
            <tr><td>{{ \Carbon\Carbon::parse($from)->format('d/m/Y') }}</td><td></td><td>Opening balance</td><td></td><td></td><td class="num">{{ $money($statement['opening_cents']) }}</td></tr>
            @foreach ($statement['entries'] as $entry)
                <tr><td>{{ $entry->entry_date->format('d/m/Y') }}</td><td>{{ $entry->document_no }}</td><td>{{ $entry->description }}</td>
                    <td class="num">{{ $entry->debit_cents ? $money($entry->debit_cents) : '' }}</td><td class="num">{{ $entry->credit_cents ? $money($entry->credit_cents) : '' }}</td><td class="num">{{ $money($entry->running_cents) }}</td></tr>
            @endforeach
        </tbody>
        <tfoot><tr class="total"><td colspan="5">Closing balance</td><td class="num">{{ $money($statement['closing_cents']) }}</td></tr></tfoot>
    </table>
    <table>
        <thead><tr>@foreach (\App\Services\Strata\StrataStatementService::AGEING_BUCKETS as $label)<th class="num">{{ $label }}</th>@endforeach<th class="num">Prepayment</th></tr></thead>
        <tbody><tr>@foreach (array_keys(\App\Services\Strata\StrataStatementService::AGEING_BUCKETS) as $bucket)<td class="num">{{ $money($statement['ageing'][$bucket]) }}</td>@endforeach<td class="num">{{ $money($statement['ageing']['prepayment']) }}</td></tr></tbody>
    </table>
@endsection
