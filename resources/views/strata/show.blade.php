@php
    $tabs = ['units' => 'Units', 'rates' => 'Charge Rates', 'billing' => 'Billing', 'invoices' => 'Invoices', 'receipts' => 'Receipts', 'outstanding' => 'Outstanding'];
    if (Gate::any(['super-admin', 'strata.import balances'])) $tabs['import'] = 'Import';
    $money = fn ($cents) => number_format(((int) $cents) / 100, 2);
@endphp
<x-app-layout>
    <div class="py-12 bg-gray-50 min-h-screen">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="mb-6">
                <a href="{{ route('admin.strata.index') }}" class="mb-3 inline-flex items-center text-indigo-600 hover:text-indigo-900 text-sm font-medium">
                    <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>
                    Back to Strata
                </a>
                <h1 class="text-3xl font-bold text-slate-900 tracking-tight">{{ $scheme->name }}</h1>
                <p class="mt-2 text-sm text-gray-500">{{ $scheme->property?->name }} · {{ \App\Models\Strata\StrataScheme::BODY_TYPES[$scheme->body_type] ?? $scheme->body_type }}@if($scheme->registration_no) · {{ $scheme->registration_no }}@endif</p>
            </div>

            <nav class="mb-6 flex gap-1 overflow-x-auto border-b border-gray-200" aria-label="Strata sections">
                @foreach ($tabs as $key => $label)
                    <a href="{{ route('admin.strata.show', [$scheme, 'tab' => $key]) }}" @if($tab === $key) aria-current="page" @endif
                       @class(['whitespace-nowrap border-b-2 px-4 py-2 text-sm font-medium',
                           'border-indigo-500 text-indigo-700' => $tab === $key,
                           'border-transparent text-gray-500 hover:border-indigo-300 hover:text-indigo-700' => $tab !== $key])>{{ $label }}</a>
                @endforeach
            </nav>

            @include('strata.tabs.'.$tab)
        </div>
    </div>
</x-app-layout>
