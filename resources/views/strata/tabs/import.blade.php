<div class="bg-white rounded-xl shadow-lg border border-gray-100 p-6 max-w-3xl">
    <h2 class="text-lg font-semibold text-slate-900">Import opening balances</h2>
    <p class="mt-1 text-sm text-gray-500">Use this once when moving a building from another system such as KBMS. Enter each unit's balance as at the cutover date. The whole file is checked first; if any row has a problem, nothing is imported.</p>
    <ol class="mt-4 list-decimal space-y-1 ps-5 text-sm text-gray-600">
        <li><a href="{{ route('admin.strata.import.template', $scheme) }}" class="font-medium text-indigo-600 hover:text-indigo-900">Download the CSV template</a> (already lists every unit).</li>
        <li>Fill <code>maintenance_balance</code> and <code>sinking_fund_balance</code> with amounts owed, and <code>prepayment</code> with any credit. Account no and share units are optional.</li>
        <li>Save as CSV and upload it below. Check the Outstanding total matches your old system on that date.</li>
    </ol>
    <x-form.form action="{{ route('admin.strata.import', $scheme) }}" method="POST" enctype="multipart/form-data" :autofocus="false" class="mt-6 grid gap-4 md:grid-cols-2">
        <div>
            <x-form.input-label for="as_of" value="Balances as at" :required="true" />
            <x-form.date-input id="as_of" name="as_of" :value="old('as_of', now()->startOfMonth()->subDay()->toDateString())" />
        </div>
        <div>
            <x-form.input-label for="file" value="CSV file" :required="true" />
            <input id="file" name="file" type="file" accept=".csv,text/csv" required class="mt-1 block w-full text-sm text-gray-700 file:mr-3 file:rounded-md file:border-0 file:bg-indigo-50 file:px-3 file:py-2 file:text-indigo-700">
        </div>
        <div class="md:col-span-2 flex justify-end"><x-form.primary-button loading="loading">Import balances</x-form.primary-button></div>
    </x-form.form>
</div>
