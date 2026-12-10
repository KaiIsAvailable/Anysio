{{-- Who pays for a completed job, linked to the owner, or to the tenant and the lease that was charged. --}}
@props(['order', 'compact' => false])
@php
    $payer = $order->payer_label;
    $chargedLease = $order->chargedLease;
    $tenant = $chargedLease?->tenant;
    $owner = $order->payerOwner();
    $linkClass = 'text-indigo-600 hover:text-indigo-900 hover:underline';
@endphp
@if($payer)
    <div {{ $attributes->merge(['class' => 'mt-1 '.($compact ? 'flex flex-wrap gap-x-2 text-xs' : '')]) }}>
        <span>Paid by {{ $payer }}:</span>
        @if($order->paid_by === 'tenant')
            @if($tenant)
                @canany(['super-admin', 'tenant.show'])
                    <a href="{{ route('admin.tenants.show', $tenant) }}" class="{{ $linkClass }}">{{ $tenant->user?->name ?? 'Not recorded' }}</a>
                @else<span>{{ $tenant->user?->name ?? 'Not recorded' }}</span>@endcanany
            @else<span>Not recorded</span>@endif
        @elseif($order->paid_by === 'owner')
            @if($owner?->owner)
                @canany(['super-admin', 'owner.show'])
                    <a href="{{ route('admin.owners.show', $owner->owner->id) }}" class="{{ $linkClass }}">{{ $owner->name }}</a>
                @else<span>{{ $owner->name }}</span>@endcanany
            @else<span>{{ $owner?->name ?? 'No owner assigned' }}</span>@endif
        @else
            <span>{{ $order->customer_name ?: 'Not recorded' }}</span>
        @endif
    </div>
    @if($chargedLease)
        <div class="mt-1 {{ $compact ? 'text-xs' : '' }}">
            <span>Lease:</span>
            @canany(['super-admin', 'leases.show'])
                <a href="{{ route('admin.leases.show', $chargedLease) }}" class="{{ $linkClass }}">{{ $chargedLease->start_date?->format('d/m/Y') ?? 'Not recorded' }} to {{ $chargedLease->end_date?->format('d/m/Y') ?? 'Not recorded' }}</a>
            @else<span>{{ $chargedLease->start_date?->format('d/m/Y') ?? 'Not recorded' }} to {{ $chargedLease->end_date?->format('d/m/Y') ?? 'Not recorded' }}</span>@endcanany
        </div>
    @endif
@endif
