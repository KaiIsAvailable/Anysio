<x-app-layout>
    <div class="py-12 bg-gray-50 min-h-screen font-sans">

        <div class="max-w-page mx-auto px-4 sm:px-6 lg:px-8">
            {{-- Header --}}
            <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 mb-8">
                <div>
                    <h1 class="text-3xl font-bold text-slate-900 tracking-tight">Leases</h1>
                    <p class="mt-2 text-sm text-gray-500">Manage and review tenant leases.</p>
                </div>
                <div class="flex-shrink-0 flex gap-2">
                    @canany(['super-admin', 'leases.agreement template'])
                    <div x-data="{ loading: false }">
                        <x-form.primary-button
                            type="button"
                            loading="loading"
                            @click="loading = true; window.location.href = '{{ route('admin.document-templates.index') }}'"
                        >
                            <svg x-show="!loading" class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
                            </svg>
                            Agreement Templates
                        </x-form.primary-button>
                    </div>
                    @endcanany

                    @canany(['super-admin', 'leases.lease controller'])
                    <div x-data="{ loading: false }">
                        <x-form.primary-button
                            type="button"
                            loading="loading"
                            @click="loading = true; window.location.href = '{{ route('admin.leases.create') }}'"
                        >
                            <svg x-show="!loading" class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
                            </svg>
                            Create Lease
                        </x-form.primary-button>
                    </div>
                    @endcanany
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-lg border border-gray-100">
                <div class="p-5 border-b border-gray-100 bg-white">
                    <div class="flex flex-col md:flex-row items-center justify-between gap-4">
                        @if(isset($packageLimitInfo))
                            <div class="flex flex-col sm:flex-row items-start sm:items-center rounded-lg bg-gray-50 p-3 border border-gray-100 gap-3 w-full md:w-auto">
                                <div class="flex items-center space-x-3">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $packageLimitInfo['isReached'] ? 'bg-red-100 text-red-800' : 'bg-emerald-100 text-emerald-800' }}">
                                        Active Leases: {{ $packageLimitInfo['current'] }} / {{ $packageLimitInfo['limit'] }}
                                    </span>
                                </div>

                                @if($packageLimitInfo['isReached'])
                                    <span class="text-xs font-medium text-red-600">
                                        ⚠️ Limit reached.
                                    </span>
                                @endif
                            </div>
                        @else
                            <div></div>
                        @endif

                        <!-- Right Side: Search Form -->
                        <div class="w-full md:w-auto flex justify-end">
                            <x-form.form
                                method="GET"
                                action="{{ route('admin.leases.index') }}"
                                class="w-full"
                            >
                                <x-table.search
                                    :isAdvanceSearch="true"
                                    :withDate="true"
                                    :showTenantField="true"
                                    :showOwnerField="true"
                                    :showPendingRenewalField="true"
                                    :showleaseableField="true"
                                    :showRoadField="true"
                                    :showLeaseableNameField="true"
                                    :showStatusField="true"
                                    :showStampingStatusField="true"
                                    :showChargeField="true"
                                    placeholder="Search by name, unit, property..."
                                />
                            </x-form.form>
                        </div>

                    </div>
                </div>

                <div class="bg-white rounded-xl shadow-lg border border-gray-100 overflow-x-auto">
                    <x-table.lease-table :leases="$leases" :showOwner="true" :showTenant="true" :showAction="true" />
                </div>
                
                <x-modals.lease-create-modal 
                    :tenants="$tenants" 
                    :leases="$modalLeases"
                    :properties="$properties" 
                    :units="$units" 
                    :rooms="$rooms" 
                    :templates="$templates" 
                    :refundTemplates="$refundTemplates" 
                    :rentFeeTypes="$rentFeeTypes" 
                    :serviceFeeTypes="$serviceFeeTypes" 
                    :depositFeeTypes="$depositFeeTypes" 
                    :managementFeeTypes="$managementFeeTypes" 
                    :itemFeeTypes="$itemFeeTypes" 
                    :leasePreviewData="$leasePreviewData" 
                />

                {{-- Cancel Lease confirmation: included by x-table.lease-table --}}

                {{-- Pagination --}}
                @if($leases && method_exists($leases, 'hasPages') && $leases->hasPages())
                    <div class="bg-white px-6 py-4 border-t border-gray-100">
                        {{ $leases->appends(request()->query())->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
