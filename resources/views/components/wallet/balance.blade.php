@props(['cents' => 0, 'url' => null])

{{-- Wallet balance with a link to the wallet transaction history. --}}
<div {{ $attributes->merge(['class' => 'pl-4']) }}>
    <p class="text-xs font-medium text-gray-400">Wallet Balance</p>
    <p class="mt-1 text-sm font-semibold tabular-nums text-slate-900">RM {{ number_format(((int) $cents) / 100, 2) }}</p>
    @if($url)
        <a href="{{ $url }}" class="mt-1 inline-flex text-xs font-semibold text-indigo-600 hover:text-indigo-800 hover:underline">View wallet transactions</a>
    @endif
</div>
