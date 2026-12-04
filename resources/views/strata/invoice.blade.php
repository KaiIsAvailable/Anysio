@php $scheme = $invoice->scheme; $money = fn ($c) => number_format($c / 100, 2); @endphp
@extends('strata.layouts.document')
@section('title', 'Invoice '.$invoice->invoice_no)
@section('toolbar')
    <a class="btn" href="{{ route('admin.strata.accounts.show', $invoice->unit_account_id) }}">Unit account</a>
@endsection
@section('doc-title')
    <h2>INVOICE</h2>
    <div>{{ $invoice->invoice_no }}</div>
    <div class="stamp {{ $invoice->status }}">{{ $invoice->status === 'issued' ? 'Unpaid' : $invoice->status }}</div>
@endsection
@section('content')
    <div class="meta">
        <div><div class="muted">Bill to</div><strong>{{ $invoice->bill_to_name }}</strong><div>Unit {{ $invoice->unitAccount?->label() }}@if($invoice->unitAccount?->account_no) · Account {{ $invoice->unitAccount->account_no }}@endif</div></div>
        <div style="text-align:right">
            <div><span class="muted">Invoice date:</span> {{ $invoice->issue_date->format('d/m/Y') }}</div>
            <div><span class="muted">Due date:</span> {{ $invoice->due_date->format('d/m/Y') }}</div>
            <div><span class="muted">Period:</span> {{ $invoice->type === 'opening_balance' ? 'Balance as at '.$invoice->period->format('d/m/Y') : $invoice->period->format('m/Y') }}</div>
        </div>
    </div>
    <table>
        <thead><tr><th>Description</th><th>Fund</th><th class="num">Qty</th><th class="num">Rate</th><th class="num">Amount (RM)</th><th class="num">Paid (RM)</th></tr></thead>
        <tbody>
            @foreach ($invoice->items as $item)
                <tr>
                    <td>{{ $item->description }}
                        @foreach ($item->allocations as $allocation)<div class="muted" style="font-size:12px">Paid by {{ $allocation->receipt?->receipt_no }} ({{ $allocation->receipt?->received_on?->format('d/m/Y') }}): {{ $money($allocation->amount_cents) }}</div>@endforeach
                    </td>
                    <td>{{ \App\Models\Strata\StrataChargeRate::FUNDS[$item->fund] ?? $item->fund }}</td>
                    <td class="num">{{ $item->quantity !== null ? rtrim(rtrim($item->quantity, '0'), '.') : '' }}</td>
                    <td class="num">{{ $item->rate !== null ? ($item->basis === 'percent_of_maintenance' ? rtrim(rtrim($item->rate, '0'), '.').'%' : rtrim(rtrim($item->rate, '0'), '.')) : '' }}</td>
                    <td class="num">{{ $money($item->amount_cents) }}</td>
                    <td class="num">{{ $money($item->paid_cents) }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr class="total"><td colspan="4">Total</td><td class="num">{{ $money($invoice->total_cents) }}</td><td class="num">{{ $money($invoice->paid_cents) }}</td></tr>
            <tr><td colspan="4"><strong>Balance due</strong></td><td class="num" colspan="2"><strong>RM {{ $money($invoice->balance_cents) }}</strong></td></tr>
        </tfoot>
    </table>
    @if ($invoice->status === 'void')<p><strong>Voided</strong> on {{ $invoice->voided_at?->format('d/m/Y') }}: {{ $invoice->void_reason }}</p>@endif
    @if ($invoice->remarks)<p class="muted">{{ $invoice->remarks }}</p>@endif
@endsection
@section('after')
    @if ($invoice->status !== 'void')
        @canany(['super-admin', 'strata.void invoice'])
            <details class="no-print">
                <summary>Void this invoice</summary>
                <form method="POST" action="{{ route('admin.strata.invoices.void', $invoice) }}" onsubmit="this.querySelector('button').disabled = true">
                    @csrf
                    <label for="void-reason" class="muted">Reason</label>
                    <input id="void-reason" type="text" name="reason" minlength="5" maxlength="500" required>
                    <button type="submit" class="btn btn-danger">Void invoice</button>
                </form>
            </details>
        @endcanany
    @endif
@endsection
