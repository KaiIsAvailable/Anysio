<x-public-layout>
    <x-slot name="title">Anysio | Rental Property Management</x-slot>
    <x-slot name="description">Manage properties, rooms, tenants, leases, rental billing and maintenance in one practical workspace with Anysio.</x-slot>

    @php
        $demoUrl = '#book-demo';
        $features = [
            ['title' => 'Properties, Units & Rooms', 'description' => 'Keep your rental spaces organized, from an entire property to an individual room.', 'items' => ['Property, unit and room records', 'Availability and tenancy details', 'Connected owner information'], 'icon' => 'M3 21h18M5 21V7l7-4 7 4v14M9 21v-6h6v6M9 9h.01M15 9h.01'],
            ['title' => 'Tenants & Leases', 'description' => 'Bring people and agreements together, with the details you need throughout a tenancy.', 'items' => ['Tenant and owner contacts, company details and documents', 'Lease dates, renewals and deposits', 'Configured recurring charges'], 'icon' => 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M16 3a4 4 0 0 1 0 8M22 21v-2a4 4 0 0 0-3-3.87M13 7a4 4 0 1 1-8 0 4 4 0 0 1 8 0Z'],
            ['title' => 'Billing & Payments', 'description' => 'Keep a clear record of what is billed, what has been received and what is still outstanding.', 'items' => ['Initial and configured recurring invoices', 'Record received and partial payments', 'Receipts and overpayment credits'], 'icon' => 'M6 3h12v18l-3-2-3 2-3-2-3 2V3ZM9 7h6M9 11h6M9 15h3'],
            ['title' => 'Shared Water Billing', 'description' => 'Manage shared water costs with meter readings and allocations connected to tenancies.', 'items' => ['Record water meter readings', 'Calculate water charges', 'Divide shared costs across tenancies'], 'icon' => 'M12 3C9 7 5 11 5 15a7 7 0 0 0 14 0c0-4-4-8-7-12ZM9 15a3 3 0 0 0 3 3'],
            ['title' => 'Maintenance Management', 'description' => 'Keep repair requests and the work that follows in one connected record.', 'items' => ['Service requests and supporting photos', 'Staff assignments', 'Progress and completion records'], 'icon' => 'M14.7 6.3a5 5 0 0 0-6.4 6.4L3 18a2.12 2.12 0 0 0 3 3l5.3-5.3a5 5 0 0 0 6.4-6.4l-3 3-3-3 3-3Z'],
            ['title' => 'Checkout & Settlements', 'description' => 'Bring the tenancy records together when a tenant moves out.', 'items' => ['Review collected deposits and unpaid bills', 'Account for credits and deductions', 'Prepare and record deposit settlements'], 'icon' => 'M9 3H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h4M13 7l5 5-5 5M8 12h13'],
        ];
        $supportingFeatures = [
            ['title' => 'Tenant Portal', 'description' => 'Give tenants a place to view leases, invoices and outstanding bills, and raise service requests.'],
            ['title' => 'Document Templates', 'description' => 'Reuse information in agreements, invoices, receipts and refund statements.'],
            ['title' => 'Bulk Editing', 'description' => 'Update multiple tenant, owner and property records through spreadsheet-style grids.'],
            ['title' => 'Staff Roles & Permissions', 'description' => 'Delegate supported tasks to your team using configured access permissions.'],
        ];
    @endphp

    <a href="#features" class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 focus:rounded-md focus:bg-white focus:p-3 focus:ring-2 focus:ring-indigo-600">Skip to features</a>
    <nav aria-label="Main navigation" class="sticky top-0 z-40 border-b border-gray-100 bg-white">
        <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-3 px-4 py-4 sm:px-6 lg:px-8">
            <a href="{{ route('welcome') }}" aria-label="Anysio home" class="rounded-md focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-600">
                <x-application-logo class="!h-10 !w-auto sm:!h-12" />
            </a>
            <div class="flex items-center gap-4 text-sm font-semibold sm:gap-7">
                <a href="#features" class="text-gray-600 hover:text-indigo-700 focus-visible:outline-indigo-600">Features</a>
                <a href="#how-it-works" class="hidden text-gray-600 hover:text-indigo-700 focus-visible:outline-indigo-600 sm:inline">How it works</a>
                <a href="{{ route('login') }}" class="text-gray-700 hover:text-indigo-700 focus-visible:outline-indigo-600">Log in</a>
                <a href="{{ $demoUrl }}" class="hidden rounded-md bg-indigo-600 px-4 py-2.5 text-white transition hover:bg-indigo-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-2 sm:inline-flex">Book a Demo</a>
            </div>
        </div>
    </nav>

    <header class="overflow-hidden border-b border-gray-100 bg-gradient-to-br from-white via-white to-indigo-50">
        <div class="mx-auto grid max-w-7xl items-center gap-12 px-4 py-16 sm:px-6 sm:py-20 lg:grid-cols-2 lg:gap-16 lg:px-8 lg:py-24">
            <div>
                <p class="mb-5 text-sm font-semibold uppercase tracking-widest text-indigo-700">Your everyday rental workspace</p>
                <h1 class="text-4xl font-bold leading-tight tracking-tight text-gray-900 sm:text-5xl lg:text-6xl">Manage your rentals with <span class="text-indigo-600">less paperwork.</span></h1>
                <p class="mt-6 max-w-xl text-lg leading-8 text-gray-600">Keep your properties, rooms, tenants, bills and maintenance organized with Anysio. From creating a lease to preparing a checkout settlement, bring your everyday rental records into one practical workspace.</p>
                <div class="mt-8 flex flex-col gap-3 sm:flex-row">
                    <a href="{{ $demoUrl }}" class="inline-flex items-center justify-center rounded-md bg-indigo-600 px-6 py-3 font-semibold text-white shadow-sm transition hover:bg-indigo-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-2">Book a Demo</a>
                    <a href="#features" class="inline-flex items-center justify-center rounded-md border border-gray-300 bg-white px-6 py-3 font-semibold text-gray-700 transition hover:bg-gray-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-2">Explore Features</a>
                </div>
                <p class="mt-4 text-sm text-gray-500">Tell us how you manage rentals, then continue to the demo site.</p>
            </div>
            <figure class="min-w-0">
                <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-xl shadow-indigo-100/50">
                    <div class="flex items-center justify-between gap-3 border-b border-gray-100 px-5 py-4">
                        <span class="font-bold text-indigo-600">Anysio</span><span class="rounded-md bg-gray-100 px-2.5 py-1 text-sm text-gray-600">Workspace overview</span>
                    </div>
                    <div class="bg-gray-50 p-5 sm:p-6">
                        <p class="text-sm font-medium text-gray-500">Everything connected</p>
                        <h2 class="mt-1 text-xl font-semibold text-gray-900">A clearer view of your rentals</h2>
                        <div class="mt-5 grid grid-cols-3 gap-2 sm:gap-3">
                            @foreach(['Rental spaces', 'Tenancies', 'Billing'] as $label)
                                <div class="rounded-xl border border-gray-100 bg-white px-2 py-4 text-center shadow-sm sm:px-3">
                                    <svg class="mx-auto mb-2 h-6 w-6 text-indigo-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $features[$loop->index]['icon'] }}" /></svg>
                                    <p class="text-sm font-semibold text-gray-700">{{ $label }}</p>
                                </div>
                            @endforeach
                        </div>
                        <div class="mt-4 rounded-xl border border-gray-100 bg-white p-4 shadow-sm">
                            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 pb-3">
                                <p class="font-semibold text-gray-800">Tenancy at a glance</p><span class="rounded-full bg-emerald-50 px-2.5 py-1 text-sm font-medium text-emerald-700">Active lease</span>
                            </div>
                            <dl class="mt-3 space-y-3 text-sm">
                                <div class="flex justify-between gap-3"><dt class="text-gray-500">Rental space</dt><dd class="text-right font-medium text-gray-800">Sample property / Room A</dd></div>
                                <div class="flex justify-between gap-3"><dt class="text-gray-500">Rental billing</dt><dd class="text-right font-medium text-gray-800">Invoices & receipts</dd></div>
                                <div class="flex justify-between gap-3"><dt class="text-gray-500">Follow-up</dt><dd class="text-right font-medium text-gray-800">Maintenance & renewals</dd></div>
                            </dl>
                        </div>
                        <p class="mt-4 rounded-lg bg-indigo-50 px-4 py-3 text-sm leading-6 text-indigo-800">From the first lease to the final settlement, keep the tenancy record together.</p>
                    </div>
                </div>
                <figcaption class="mt-3 text-center text-sm text-gray-500">Illustrative workspace preview. No live customer data.</figcaption>
            </figure>
        </div>
    </header>

    <section aria-labelledby="audience-heading" class="border-b border-gray-100 bg-white">
        <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
            <h2 id="audience-heading" class="text-center text-base font-medium text-gray-500">Built for the people who manage rental spaces</h2>
            <ul class="mt-6 grid grid-cols-2 gap-4 text-center font-semibold text-gray-800 md:grid-cols-4">
                @foreach(['Landlords', 'Property Agents', 'Property Managers', 'Co-living & Room-rental Operators'] as $audience)
                    <li class="rounded-lg bg-gray-50 px-4 py-4">{{ $audience }}</li>
                @endforeach
            </ul>
        </div>
    </section>

    <section id="features" aria-labelledby="features-heading" class="scroll-mt-24 bg-gray-50">
        <div class="mx-auto max-w-7xl px-4 py-16 sm:px-6 sm:py-20 lg:px-8">
            <div class="max-w-2xl">
                <p class="text-sm font-semibold uppercase tracking-widest text-indigo-700">Made for daily rental operations</p>
                <h2 id="features-heading" class="mt-3 text-3xl font-bold tracking-tight text-gray-900 sm:text-4xl">From available room to completed tenancy.</h2>
                <p class="mt-4 text-lg leading-8 text-gray-600">Keep the details of your spaces, people and payments connected, so everyday work is easier to follow.</p>
            </div>
            <div class="mt-10 grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                @foreach($features as $feature)
                    <article class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
                        <div class="mb-5 inline-flex rounded-xl bg-indigo-50 p-3 text-indigo-600"><svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $feature['icon'] }}" /></svg></div>
                        <h3 class="text-xl font-semibold text-gray-900">{{ $feature['title'] }}</h3>
                        <p class="mt-3 leading-7 text-gray-600">{{ $feature['description'] }}</p>
                        <ul class="mt-5 space-y-3 text-sm leading-6 text-gray-600">
                            @foreach($feature['items'] as $item)
                                <li class="flex items-start gap-2"><svg class="mt-1 h-4 w-4 shrink-0 text-indigo-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m5 12 4 4L19 6" /></svg><span>{{ $item }}</span></li>
                            @endforeach
                        </ul>
                    </article>
                @endforeach
            </div>
            <div class="mt-12 border-t border-gray-200 pt-10">
                <h3 class="text-2xl font-semibold text-gray-900">The tools around your tenancies, too.</h3>
                <div class="mt-6 grid gap-8 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach($supportingFeatures as $feature)
                        <div class="border-l-2 border-indigo-200 pl-4"><h4 class="font-semibold text-gray-900">{{ $feature['title'] }}</h4><p class="mt-2 leading-7 text-gray-600">{{ $feature['description'] }}</p></div>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    <section id="how-it-works" aria-labelledby="workflow-heading" class="scroll-mt-24 border-y border-gray-100 bg-white">
        <div class="mx-auto max-w-7xl px-4 py-16 sm:px-6 sm:py-20 lg:px-8">
            <p class="text-sm font-semibold uppercase tracking-widest text-indigo-700">How it works</p>
            <h2 id="workflow-heading" class="mt-3 text-3xl font-bold tracking-tight text-gray-900 sm:text-4xl">One practical workflow.</h2>
            <ol class="mt-10 grid gap-8 md:grid-cols-3">
                <li class="border-t-2 border-indigo-600 pt-6"><h3 class="text-xl font-semibold text-gray-900">Add your rental spaces</h3><p class="mt-3 leading-7 text-gray-600">Organize properties, units and rooms, then bring your owner and tenant records together.</p></li>
                <li class="border-t-2 border-indigo-300 pt-6"><h3 class="text-xl font-semibold text-gray-900">Create your tenancies</h3><p class="mt-3 leading-7 text-gray-600">Connect tenants to rental spaces and record lease dates, deposits and recurring charges.</p></li>
                <li class="border-t-2 border-indigo-200 pt-6"><h3 class="text-xl font-semibold text-gray-900">Manage bills and follow-up</h3><p class="mt-3 leading-7 text-gray-600">Track invoices, record received payments, allocate water costs and follow maintenance through to completion.</p></li>
            </ol>
        </div>
    </section>

    <section id="workspace" aria-labelledby="workspace-heading" class="scroll-mt-24 bg-gray-50">
        <div class="mx-auto max-w-7xl px-4 py-16 sm:px-6 sm:py-20 lg:px-8">
            <div class="max-w-2xl">
                <p class="text-sm font-semibold uppercase tracking-widest text-indigo-700">A closer look</p>
                <h2 id="workspace-heading" class="mt-3 text-3xl font-bold tracking-tight text-gray-900 sm:text-4xl">Clear records. Easier follow-up.</h2>
                <p class="mt-4 text-lg leading-8 text-gray-600">Explore how the key parts of a tenancy fit together. These simplified illustrations show the types of records Anysio brings into your workspace.</p>
            </div>
            <div class="mt-10 grid gap-6 md:grid-cols-2">
                <article class="overflow-hidden rounded-2xl border border-gray-200 bg-white">
                    <div class="border-b border-gray-100 p-6"><h3 class="text-xl font-semibold">Dashboard</h3><p class="mt-2 leading-7 text-gray-600">See leases needing attention and maintenance follow-up.</p></div>
                    <div class="space-y-3 bg-gray-50 p-6">
                        <div class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-gray-200 bg-white p-4"><span class="font-medium text-gray-700">Leases needing attention</span><span class="rounded-full bg-amber-50 px-3 py-1 text-sm text-amber-800">Renewals & end dates</span></div>
                        <div class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-gray-200 bg-white p-4"><span class="font-medium text-gray-700">Maintenance requests</span><span class="rounded-full bg-indigo-50 px-3 py-1 text-sm text-indigo-700">Work in progress</span></div>
                    </div>
                </article>
                <article class="overflow-hidden rounded-2xl border border-gray-200 bg-white">
                    <div class="border-b border-gray-100 p-6"><h3 class="text-xl font-semibold">Billing & payment records</h3><p class="mt-2 leading-7 text-gray-600">Follow each invoice through received payments and receipts.</p></div>
                    <div class="bg-gray-50 p-6"><div class="overflow-hidden rounded-lg border border-gray-200 bg-white">
                        <table class="w-full text-left text-sm"><caption class="sr-only">Illustrative billing records</caption><thead class="bg-gray-100 text-gray-600"><tr><th scope="col" class="px-4 py-3 font-medium">Record</th><th scope="col" class="px-4 py-3 font-medium">Status</th></tr></thead><tbody class="divide-y divide-gray-100"><tr><td class="px-4 py-3 text-gray-700">Rental invoice</td><td class="px-4 py-3 text-amber-800">Partially paid</td></tr><tr><td class="px-4 py-3 text-gray-700">Received payment</td><td class="px-4 py-3 text-emerald-700">Recorded</td></tr></tbody></table>
                    </div></div>
                </article>
                <article class="overflow-hidden rounded-2xl border border-gray-200 bg-white">
                    <div class="border-b border-gray-100 p-6"><h3 class="text-xl font-semibold">Shared water allocation</h3><p class="mt-2 leading-7 text-gray-600">Keep readings, charges and tenancy allocations connected.</p></div>
                    <div class="bg-gray-50 p-6"><div class="rounded-lg border border-gray-200 bg-white p-4"><p class="text-sm font-medium text-gray-500">Water billing record</p><ul class="mt-3 divide-y divide-gray-100 text-sm text-gray-700"><li class="flex justify-between gap-3 pb-3"><span>Meter readings</span><span class="font-medium">Consumption</span></li><li class="flex justify-between gap-3 py-3"><span>Water charges</span><span class="font-medium">Shared costs</span></li><li class="flex justify-between gap-3 pt-3"><span>Tenancy allocations</span><span class="font-medium">Billing records</span></li></ul></div></div>
                </article>
                <article class="overflow-hidden rounded-2xl border border-gray-200 bg-white">
                    <div class="border-b border-gray-100 p-6"><h3 class="text-xl font-semibold">Tenant Portal</h3><p class="mt-2 leading-7 text-gray-600">Give tenants a dedicated place for their rental information.</p></div>
                    <div class="bg-gray-50 p-6"><div class="rounded-lg border border-gray-200 bg-white p-4"><p class="font-semibold text-gray-800">My tenancy</p><div class="mt-4 grid grid-cols-2 gap-3 text-sm font-medium text-indigo-700"><span class="rounded-lg bg-indigo-50 p-3">My leases</span><span class="rounded-lg bg-indigo-50 p-3">My invoices</span><span class="rounded-lg bg-indigo-50 p-3">Outstanding bills</span><span class="rounded-lg bg-indigo-50 p-3">Service requests</span></div></div></div>
                </article>
            </div>
            <p class="mt-5 text-sm text-gray-500">Illustrative previews, not product screenshots. Visit the demo site to explore the actual system.</p>
        </div>
    </section>

    <section aria-labelledby="improvements-heading" class="border-t border-gray-200 bg-white">
        <div class="mx-auto grid max-w-7xl gap-8 px-4 py-16 sm:px-6 sm:py-20 lg:grid-cols-2 lg:gap-16 lg:px-8">
            <div>
                <p class="text-sm font-semibold uppercase tracking-widest text-indigo-700">Growing with your rental needs</p>
                <h2 id="improvements-heading" class="mt-3 text-3xl font-bold tracking-tight text-gray-900 sm:text-4xl">Always improving. Shaped by your feedback.</h2>
                <p class="mt-4 text-lg leading-8 text-gray-600">Anysio is actively being developed. We continue to improve existing features and add capabilities, so some workflows may not yet cover everything your operation needs.</p>
            </div>
            <div class="rounded-2xl border border-gray-200 bg-gray-50 p-6">
                <h3 class="text-xl font-semibold text-gray-900">Have a requirement we do not support yet?</h3>
                <p class="mt-3 leading-7 text-gray-600">Tell us how your rental operation works and what you need. We welcome feature requests and customization discussions, and will review your requirements with you to explore what we can implement.</p>
                <p class="mt-4 text-sm leading-6 text-gray-500">Share your requirements when you try the demo. Customizations and new features are subject to review and an agreed scope.</p>
            </div>
        </div>
    </section>

    <section id="book-demo" aria-labelledby="demo-heading" class="scroll-mt-24 bg-white px-4 py-16 sm:px-6 sm:py-20 lg:px-8">
        <div class="mx-auto max-w-7xl rounded-2xl bg-indigo-600 px-6 py-12 text-center sm:px-12">
            <h2 id="demo-heading" class="text-3xl font-bold tracking-tight text-white sm:text-4xl">See how Anysio fits your rental operation.</h2>
            <p class="mx-auto mt-4 max-w-2xl text-lg leading-8 text-indigo-100">From managing a few rooms to coordinating a team, explore a more organized way to handle your everyday rental records.</p>
            <div class="mx-auto mt-8 max-w-2xl rounded-xl bg-white p-6 text-left text-gray-900 sm:p-8">
                <x-auth-session-status class="mb-4" :status="session('status')" />
                <x-form.form :action="route('demo.start')" method="POST" :autofocus="false">
                    <fieldset>
                        <legend class="text-xl font-semibold">How do you manage your rentals?</legend>
                        <p class="mt-2 leading-7 text-gray-600">Choose the option that best describes you so we can understand your requirements.</p>
                        <div class="mt-5 space-y-3">
                            <label class="flex cursor-pointer items-start gap-3 rounded-lg border border-gray-200 p-4 hover:border-indigo-400">
                                <input type="radio" name="role" value="owner" required @checked(old('role') === 'owner') class="mt-1 border-gray-300 text-indigo-600 focus:ring-indigo-500">
                                <span><span class="block font-semibold">Owner</span><span class="mt-1 block text-sm leading-6 text-gray-600">I manage my own properties or rentals.</span></span>
                            </label>
                            <label class="flex cursor-pointer items-start gap-3 rounded-lg border border-gray-200 p-4 hover:border-indigo-400">
                                <input type="radio" name="role" value="agent" required @checked(old('role') === 'agent') class="mt-1 border-gray-300 text-indigo-600 focus:ring-indigo-500">
                                <span><span class="block font-semibold">Agent</span><span class="mt-1 block text-sm leading-6 text-gray-600">I help multiple owners manage their properties or rentals.</span></span>
                            </label>
                        </div>
                    </fieldset>
                    <div class="mt-6"><x-form.primary-button type="submit" loading="loading" class="w-full">Continue to Demo Registration</x-form.primary-button></div>
                    <p class="mt-3 text-sm leading-6 text-gray-500">Your choice will be selected on the demo registration form. You can change it there.</p>
                </x-form.form>
            </div>
        </div>
    </section>

    <footer class="border-t border-gray-200 bg-gray-50">
        <div class="mx-auto flex max-w-7xl flex-col gap-6 px-4 py-8 sm:px-6 md:flex-row md:items-center md:justify-between lg:px-8">
            <div><p class="text-lg font-bold text-gray-900">Anysio</p><p class="mt-1 text-sm leading-6 text-gray-600">Properties, people and rental records. In one place.</p></div>
            <nav aria-label="Footer navigation" class="flex flex-wrap gap-6 text-sm font-medium text-gray-600"><a href="#features" class="hover:text-indigo-700 focus-visible:outline-indigo-600">Features</a><a href="#workspace" class="hover:text-indigo-700 focus-visible:outline-indigo-600">Workspace overview</a><a href="{{ route('login') }}" class="hover:text-indigo-700 focus-visible:outline-indigo-600">Log in</a></nav>
        </div>
        <div class="mx-auto max-w-7xl border-t border-gray-200 px-4 py-5 text-sm text-gray-500 sm:px-6 lg:px-8">&copy; {{ date('Y') }} Anysio. All rights reserved.</div>
    </footer>
</x-public-layout>
