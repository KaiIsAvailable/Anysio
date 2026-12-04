<x-app-layout>
    <div class="py-12 bg-gray-50 min-h-screen">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
            <div>
                <h1 class="text-3xl font-bold text-slate-900 tracking-tight">Strata Management</h1>
                <p class="mt-2 text-sm text-gray-500">Bill unit owners for maintenance and sinking fund, record official receipts and print account statements.</p>
            </div>

            <div class="bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[720px] divide-y divide-gray-200 text-left">
                        <thead class="bg-gray-50">
                            <tr>
                                <x-table.th name="Building" />
                                <x-table.th name="Management Body" />
                                <x-table.th name="Units" />
                                @can('super-admin')<x-table.th name="Account" />@endcan
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($schemes as $scheme)
                                <tr class="hover:bg-indigo-50">
                                    <td class="px-6 py-4">
                                        <a href="{{ route('admin.strata.show', $scheme) }}" class="text-sm font-semibold text-indigo-600 hover:text-indigo-900">{{ $scheme->name }}</a>
                                        <div class="mt-1 text-sm text-gray-500">{{ $scheme->property?->name }}</div>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-slate-900">
                                        {{ \App\Models\Strata\StrataScheme::BODY_TYPES[$scheme->body_type] ?? $scheme->body_type }}
                                        @if ($scheme->registration_no)<div class="mt-1 text-xs text-gray-500">{{ $scheme->registration_no }}</div>@endif
                                    </td>
                                    <td class="px-6 py-4 text-sm tabular-nums text-slate-900">{{ number_format($scheme->unit_accounts_count) }}</td>
                                    @can('super-admin')<td class="px-6 py-4 text-sm text-gray-500">{{ $scheme->manager?->name }}</td>@endcan
                                </tr>
                            @empty
                                <tr><td colspan="4" class="px-6 py-10 text-center text-sm text-gray-500">No strata buildings yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="p-4">{{ $schemes->links() }}</div>
            </div>

            @canany(['super-admin', 'strata.manage setup'])
                <div class="bg-white rounded-xl shadow-lg border border-gray-100 p-6">
                    <h2 class="text-lg font-semibold text-slate-900">Set up a strata building</h2>
                    <p class="mt-1 text-sm text-gray-500">Choose an existing property. Every unit in it gets a billing account; rental data for the property is not changed.</p>
                    @if ($properties->isEmpty())
                        <p class="mt-4 text-sm text-gray-500">All your properties are already set up. Add the building under Properties first.</p>
                    @else
                        <x-form.form action="{{ route('admin.strata.store') }}" method="POST" class="mt-6 grid gap-4 md:grid-cols-2">
                            <div>
                                <x-form.input-label for="property_id" value="Property" :required="true" />
                                <x-form.input-select id="property_id" name="property_id" :options="$properties" value-field="id" label-field="name" :value="old('property_id')" placeholder="Select property" />
                            </div>
                            <div>
                                <x-form.input-label for="name" value="Management body name" :required="true" />
                                <x-form.text-input id="name" name="name" :value="old('name')" maxlength="255" required placeholder="e.g. JMB Pangsapuri Awana" />
                            </div>
                            <div>
                                <x-form.input-label for="body_type" value="Body type" :required="true" />
                                <x-form.input-select id="body_type" name="body_type" :options="\App\Models\Strata\StrataScheme::BODY_TYPES" :value="old('body_type', 'jmb')" />
                            </div>
                            <div>
                                <x-form.input-label for="registration_no" value="Registration no." />
                                <x-form.text-input id="registration_no" name="registration_no" :value="old('registration_no')" maxlength="100" />
                            </div>
                            <div>
                                <x-form.input-label for="due_days" value="Days until due" :required="true" info="Invoices are dated the 1st of the month and fall due this many days later." />
                                <x-form.text-input id="due_days" name="due_days" type="number" min="0" max="365" :value="old('due_days', 30)" required />
                            </div>
                            <div class="md:col-span-2 flex justify-end">
                                <x-form.primary-button loading="loading">Set up building</x-form.primary-button>
                            </div>
                        </x-form.form>
                    @endif
                </div>
            @endcanany
        </div>
    </div>
</x-app-layout>
