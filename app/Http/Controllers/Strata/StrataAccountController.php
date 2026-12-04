<?php

namespace App\Http\Controllers\Strata;

use App\Http\Controllers\Controller;
use App\Models\Strata\{StrataInvoice, StrataReceipt, StrataUnitAccount};
use App\Services\Strata\{StrataAccess, StrataReceiptService, StrataStatementService};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth, Gate};
use Illuminate\Validation\Rule;

class StrataAccountController extends Controller
{
    public function __construct(private StrataAccess $access) {}

    public function show(Request $request, StrataUnitAccount $account, StrataStatementService $statements)
    {
        if (!Gate::any(['super-admin', 'strata.view statement'])) return view('errors.403');
        $this->access->scheme($account->scheme);
        [$from, $to] = $this->range($request);
        $account->load('scheme.property', 'unit.owner', 'unit.owners');
        $statement = $statements->statement($account, $from, $to);
        $openInvoices = StrataInvoice::where('unit_account_id', $account->id)
            ->whereIn('status', [StrataInvoice::STATUS_ISSUED, StrataInvoice::STATUS_PARTIAL])->orderBy('due_date')->orderBy('invoice_no')->get();
        $view = $request->boolean('print') ? 'strata.statement-print' : 'strata.account';

        return view($view, compact('account', 'statement', 'from', 'to', 'openInvoices'));
    }

    public function storeReceipt(Request $request, StrataUnitAccount $account, StrataReceiptService $receipts)
    {
        if (!Gate::any(['super-admin', 'strata.record receipt'])) return redirect()->back()->with('error', 'You have no permission.');
        $this->access->scheme($account->scheme);
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0', 'max:99999999', 'decimal:0,2'], 'received_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'method' => ['required', Rule::in(array_keys(StrataReceipt::METHODS))], 'reference' => ['nullable', 'string', 'max:100'],
            'received_from' => ['nullable', 'string', 'max:255'], 'remarks' => ['nullable', 'string', 'max:500'],
            'invoice_ids' => ['nullable', 'array', 'max:500'], 'invoice_ids.*' => ['ulid'],
        ]);
        $data['amount_cents'] = \App\Services\UtilityDecimal::scaled($data['amount'], 2);
        $receipt = $receipts->record($account, $data, Auth::user());

        return redirect()->route('admin.strata.receipts.show', $receipt)->with('success', "Official receipt {$receipt->receipt_no} recorded.");
    }

    public function showReceipt(StrataReceipt $receipt)
    {
        if (!Gate::any(['super-admin', 'strata.tab'])) return view('errors.403');
        $this->access->scheme($receipt->scheme);
        $receipt->load(['allocations' => fn ($q) => $q->whereNull('reversed_at')->with('invoiceItem.invoice:id,invoice_no,period,type'),
            'scheme.property', 'unitAccount.unit']);

        return view('strata.receipt', compact('receipt'));
    }

    public function cancelReceipt(Request $request, StrataReceipt $receipt, StrataReceiptService $receipts)
    {
        if (!Gate::any(['super-admin', 'strata.cancel receipt'])) return redirect()->back()->with('error', 'You have no permission.');
        $this->access->scheme($receipt->scheme);
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:500']]);
        $receipts->cancel($receipt, $data['reason'], Auth::user());

        return back()->with('success', "Receipt {$receipt->receipt_no} cancelled. The invoices it paid are open again.");
    }

    private function range(Request $request): array
    {
        $data = validator($request->only('from', 'to'), ['from' => ['nullable', 'date_format:Y-m-d'], 'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from']])->validate();

        return [$data['from'] ?? now()->startOfYear()->toDateString(), $data['to'] ?? now()->toDateString()];
    }
}
