@props(['invoice'])
@php($status = strtolower((string) $invoice->status))
<span {{ $attributes->merge(['class' => 'inline-flex rounded-full px-2 py-0.5 text-xs font-semibold uppercase '.get_status_badge($status)]) }}>{{ match ($status) { 'paid' => 'Paid', 'partial' => 'Partly paid', 'void' => 'Void', 'overdue' => 'Overdue', default => 'Unpaid' } }}</span>
