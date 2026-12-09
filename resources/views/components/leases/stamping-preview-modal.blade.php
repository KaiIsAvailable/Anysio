{{-- One per page: shows the certificate sent by <x-leases.view-stamping-button />, in the shared preview modal. --}}
<div class="hidden" x-data="{ openReceipt: false, receiptImage: '', receiptUser: '', receiptDate: '', isPdf: true }"
    @stamping-preview-open.window="receiptImage = $event.detail.url; receiptUser = $event.detail.user; receiptDate = $event.detail.date; isPdf = $event.detail.is_pdf; openReceipt = true">
    <x-modals.receipt-preview-modal title="Stamping Certificate" imageAlt="Stamping certificate" :shake-on-backdrop="true" />
</div>
