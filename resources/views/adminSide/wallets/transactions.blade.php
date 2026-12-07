<x-app-layout>
    <div class="max-w-page mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col md:flex-row justify-between items-start md:items-end gap-4 mb-8">
            <div>
                <a href="{{ $backUrl }}" class="mb-3 inline-flex items-center text-indigo-600 hover:text-indigo-900 text-sm font-medium transition-colors">
                    <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path>
                    </svg>
                    {{ $backLabel }}
                </a>
                <h1 class="text-3xl font-bold text-slate-900 tracking-tight">Wallet Transactions</h1>
                <p class="mt-2 text-sm text-gray-500">{{ $holderType }}: <span class="font-semibold text-slate-700">{{ $holderName }}</span></p>
            </div>
            <div class="rounded-xl border border-gray-100 bg-white px-5 py-3 shadow-sm text-right">
                <p class="text-xs font-medium text-gray-400">Current Balance</p>
                <p class="mt-0.5 text-xl font-bold tabular-nums text-slate-900">RM {{ number_format($walletCents / 100, 2) }}</p>
            </div>
        </div>

        <div class="bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden">
            <div class="p-5 border-b border-gray-100 bg-white">
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-gray-100 text-gray-700">
                    Transactions: {{ number_format($transactions->total()) }}
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[900px] divide-y divide-gray-200 text-left">
                    <thead class="bg-gray-50">
                        <tr>
                            <x-table.th name="Date" />
                            <x-table.th name="Activity" />
                            <x-table.th name="Details" />
                            <x-table.th name="Amount" />
                            <x-table.th name="Balance After" />
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 bg-white">
                        @forelse($transactions as $transaction)
                            <tr class="hover:bg-indigo-50 transition-colors duration-150">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm text-slate-900">{{ $transaction->created_at?->format('d/m/Y') ?? '—' }}</div>
                                    <div class="mt-1 text-xs text-gray-400">{{ $transaction->created_at?->format('H:i') }}</div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span @class([
                                        'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold',
                                        'bg-emerald-50 text-emerald-700' => $transaction->amount > 0,
                                        'bg-rose-50 text-rose-700' => $transaction->amount <= 0,
                                    ])>{{ $transaction->label }}</span>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="text-sm text-slate-900">{{ $transaction->details }}</div>
                                    @if(filled($transaction->remarks) && $transaction->remarks !== $transaction->details)
                                        <div class="mt-1 text-xs text-gray-400">{{ $transaction->remarks }}</div>
                                    @endif
                                </td>
                                <td @class([
                                    'px-6 py-4 whitespace-nowrap text-sm font-semibold tabular-nums',
                                    'text-emerald-600' => $transaction->amount > 0,
                                    'text-rose-600' => $transaction->amount <= 0,
                                ])>
                                    {{ $transaction->amount > 0 ? '+' : '−' }} RM {{ number_format(abs($transaction->amount) / 100, 2) }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm tabular-nums text-slate-700">RM {{ number_format($transaction->balance_after_cents / 100, 2) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-16 text-center">
                                    <p class="text-sm font-semibold text-slate-900">No wallet transactions yet.</p>
                                    <p class="mt-2 text-sm text-gray-500">Overpayments, wallet payments and refunds will appear here.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($transactions->hasPages())
                <div class="bg-white px-6 py-4 border-t border-gray-100">
                    {{ $transactions->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
