@php $scheme = $receipt->scheme; $money = fn ($c) => number_format($c / 100, 2); @endphp
@extends('strata.layouts.document')
@section('title', 'Official Receipt '.$receipt->receipt_no)
@section('toolbar')
    <a class="btn" href="{{ route('admin.strata.accounts.show', $receipt->unit_account_id) }}">Unit account</a>
@endsection
@section('doc-title')
    <h2>OFFICIAL RECEIPT</h2>
    <div>{{ $receipt->receipt_no }}</div>
    <div class="stamp {{ $receipt->status }}">{{ $receipt->status }}</div>
@endsection
@section('content')
    <div class="meta">
        <div><div class="muted">Received from</div><strong>{{ $receipt->received_from }}</strong><div>Unit {{ $receipt->unitAccount?->label() }}@if($receipt->unitAccount?->account_no) · Account {{ $receipt->unitAccount->account_no }}@endif</div></div>
        <div style="text-align:right">
            <div><span class="muted">Date:</span> {{ $receipt->received_on->format('d/m/Y') }}</div>
            <div><span class="muted">Method:</span> {{ \App\Models\Strata\StrataReceipt::METHODS[$receipt->method] ?? $receipt->method }}</div>
            @if ($receipt->reference)<div><span class="muted">Reference:</span> {{ $receipt->reference }}</div>@endif
        </div>
    </div>
    <table>
        <thead><tr><th>Payment for</th><th>Description</th><th class="num">Amount (RM)</th></tr></thead>
        <tbody>
            @forelse ($receipt->allocations as $allocation)
                <tr><td>{{ $allocation->invoiceItem?->invoice?->invoice_no }}</td><td>{{ $allocation->invoiceItem?->description }}</td><td class="num">{{ $money($allocation->amount_cents) }}</td></tr>
            @empty
                @if ($receipt->status === 'posted')<tr><td colspan="3" class="muted">Not yet applied to any invoice.</td></tr>@endif
            @endforelse
            @if ($receipt->unallocated_cents > 0)
                <tr><td>Prepayment</td><td>Held as advance payment for future bills</td><td class="num">{{ $money($receipt->unallocated_cents) }}</td></tr>
            @endif
        </tbody>
        <tfoot><tr class="total"><td colspan="2">Total received</td><td class="num">RM {{ $money($receipt->amount_cents) }}</td></tr></tfoot>
    </table>
    @if ($receipt->remarks)<p class="muted">{{ $receipt->remarks }}</p>@endif
    @if ($receipt->status === 'cancelled')<p><strong>Cancelled</strong> on {{ $receipt->cancelled_at?->format('d/m/Y') }}: {{ $receipt->cancel_reason }}</p>@endif
@endsection
@section('after')
    @if ($receipt->status === 'posted')
        @canany(['super-admin', 'strata.cancel receipt'])
            <details class="no-print">
                <summary>Cancel this receipt</summary>
                <form method="POST" action="{{ route('admin.strata.receipts.cancel', $receipt) }}" onsubmit="this.querySelector('button').disabled = true">
                    @csrf
                    <label for="cancel-reason" class="muted">Reason</label>
                    <input id="cancel-reason" type="text" name="reason" minlength="5" maxlength="500" required>
                    <button type="submit" class="btn btn-danger">Cancel receipt</button>
                </form>
            </details>
        @endcanany
    @endif
@endsection
