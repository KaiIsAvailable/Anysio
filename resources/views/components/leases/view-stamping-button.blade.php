{{-- VIEW STAMPING: opens the lease's stamping certificate in <x-leases.stamping-preview-modal />, which must be on the page once. --}}
@props(['lease', 'size' => 'md'])

@if ($lease->stamping_status && $lease->stamping_cert_path)
    @php
        $preview = [
            'url' => route('admin.leases.cert-file', $lease->id),
            'user' => 'Reference No: ' . ($lease->stamping_reference_no ?: 'N/A'),
            'date' => $lease->stamped_at ? 'Stamped on ' . $lease->stamped_at->format('d/m/Y') : '',
            'is_pdf' => strtolower(pathinfo($lease->stamping_cert_path, PATHINFO_EXTENSION)) === 'pdf',
        ];
    @endphp
    <x-form.primary-button type="button" :size="$size"
        @click.stop="$dispatch('stamping-preview-open', {{ \Illuminate\Support\Js::from($preview) }})"
        {{ $attributes->merge(['class' => '!text-emerald-700 !bg-emerald-50 hover:!bg-emerald-100 !border-emerald-200 focus:!bg-emerald-50 active:!bg-emerald-50']) }}>
        VIEW STAMPING
    </x-form.primary-button>
@endif
