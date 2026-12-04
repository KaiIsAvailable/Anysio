@php use App\Models\Strata\StrataChargeRate; @endphp
<div class="space-y-6">
    <div class="bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden">
        <div class="border-b border-gray-100 p-5">
            <h2 class="text-lg font-semibold text-slate-900">Charge rates</h2>
            <p class="mt-1 text-sm text-gray-500">A new rate closes the previous one the day before it starts. Invoices already issued keep their rate.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[800px] divide-y divide-gray-200 text-left">
                <thead class="bg-gray-50"><tr>
                    <x-table.th name="Charge" /><x-table.th name="Fund" /><x-table.th name="Basis" /><x-table.th name="Rate" /><x-table.th name="Effective" />
                </tr></thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($rates as $rate)
                        <tr @class(['text-gray-400' => $rate->effective_to && $rate->effective_to->isPast()])>
                            <td class="px-6 py-3 text-sm font-semibold">{{ $rate->name }}<div class="text-xs font-normal text-gray-500">{{ StrataChargeRate::CODES[$rate->code] ?? $rate->code }}</div></td>
                            <td class="px-6 py-3 text-sm">{{ StrataChargeRate::FUNDS[$rate->fund] ?? $rate->fund }}</td>
                            <td class="px-6 py-3 text-sm">{{ StrataChargeRate::BASES[$rate->basis] ?? $rate->basis }}</td>
                            <td class="px-6 py-3 text-sm tabular-nums">{{ $rate->basis === 'percent_of_maintenance' ? rtrim(rtrim($rate->rate, '0'), '.').'%' : 'RM '.rtrim(rtrim($rate->rate, '0'), '.') }}</td>
                            <td class="px-6 py-3 text-sm">{{ $rate->effective_from->format('d/m/Y') }} – {{ $rate->effective_to?->format('d/m/Y') ?? 'ongoing' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-6 py-10 text-center text-sm text-gray-500">No charge rates yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @canany(['super-admin', 'strata.manage setup'])
        <div class="bg-white rounded-xl shadow-lg border border-gray-100 p-6">
            <h2 class="text-lg font-semibold text-slate-900">Add or change a rate</h2>
            <x-form.form action="{{ route('admin.strata.rates.store', $scheme) }}" method="POST" :autofocus="false" class="mt-4 grid gap-4 md:grid-cols-3">
                <div>
                    <x-form.input-label for="code" value="Charge" :required="true" />
                    <x-form.input-select id="code" name="code" :options="StrataChargeRate::CODES" :value="old('code', 'maintenance')" />
                </div>
                <div>
                    <x-form.input-label for="rate-name" value="Name on invoice" :required="true" />
                    <x-form.text-input id="rate-name" name="name" :value="old('name', 'Maintenance fee')" maxlength="100" required />
                </div>
                <div>
                    <x-form.input-label for="fund" value="Fund" :required="true" />
                    <x-form.input-select id="fund" name="fund" :options="StrataChargeRate::FUNDS" :value="old('fund', 'maintenance')" />
                </div>
                <div>
                    <x-form.input-label for="basis" value="Basis" :required="true" />
                    <x-form.input-select id="basis" name="basis" :options="StrataChargeRate::BASES" :value="old('basis', 'share_unit')" />
                </div>
                <div>
                    <x-form.input-label for="rate" value="Rate (RM, or % for percentage)" :required="true" />
                    <x-form.text-input id="rate" name="rate" type="number" step="0.0001" min="0.0001" :value="old('rate')" required />
                </div>
                <div>
                    <x-form.input-label for="effective_from" value="Effective from" :required="true" />
                    <x-form.date-input id="effective_from" name="effective_from" :value="old('effective_from', now()->startOfMonth()->toDateString())" />
                </div>
                <div class="md:col-span-3 flex justify-end"><x-form.primary-button loading="loading">Save rate</x-form.primary-button></div>
            </x-form.form>
        </div>
    @endcanany
</div>
