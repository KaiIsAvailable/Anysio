{{-- The payment and void windows used by <x-invoices.action-buttons>. Include once per page; after saving, the page reloads. --}}
@canany(['super-admin', 'invoice.record payment', 'invoice.void'])
    <div x-data="{ openPayment: false, shakePayment: false, paymentData: { id: '', invoiceNo: '', dueDate: '', totalAmount: 0, invoiceItems: [], walletBalance: 0, actionUrl: '' } }">
        @canany(['super-admin', 'invoice.record payment'])<x-modals.payment-modal />@endcanany
        @canany(['super-admin', 'invoice.void'])<x-modals.void-invoice-modal />@endcanany
    </div>
@endcanany
