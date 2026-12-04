<?php

namespace App\Http\Controllers\Strata;

use App\Http\Controllers\Controller;
use App\Models\Strata\{StrataInvoice, StrataScheme, StrataUnitAccount};
use App\Services\Strata\{StrataAccess, StrataBillingService, StrataInvoiceService, StrataOpeningBalanceImporter};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth, Gate};

class StrataBillingController extends Controller
{
    public function __construct(private StrataAccess $access) {}

    public function generate(Request $request, StrataScheme $scheme, StrataBillingService $billing)
    {
        if (!Gate::any(['super-admin', 'strata.generate billing'])) return redirect()->back()->with('error', 'You have no permission.');
        $this->access->scheme($scheme);
        $data = $request->validate(['month' => ['required', 'date_format:Y-m'], 'digest' => ['required', 'string', 'size:64']]);
        $count = $billing->generate($scheme, $data['month'], $data['digest'], Auth::user());

        return redirect()->route('admin.strata.show', [$scheme, 'tab' => 'invoices'])
            ->with('success', $count ? "{$count} invoice(s) generated for ".\Carbon\Carbon::createFromFormat('!Y-m', $data['month'])->format('m/Y').'.' : 'No new invoices were needed.');
    }

    public function showInvoice(StrataInvoice $invoice)
    {
        if (!Gate::any(['super-admin', 'strata.tab'])) return view('errors.403');
        $this->access->scheme($invoice->scheme);
        $invoice->load(['items.allocations' => fn ($q) => $q->whereNull('reversed_at')->with('receipt:id,receipt_no,received_on'),
            'scheme.property', 'unitAccount.unit']);

        return view('strata.invoice', compact('invoice'));
    }

    public function voidInvoice(Request $request, StrataInvoice $invoice, StrataInvoiceService $invoices)
    {
        if (!Gate::any(['super-admin', 'strata.void invoice'])) return redirect()->back()->with('error', 'You have no permission.');
        $this->access->scheme($invoice->scheme);
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:500']]);
        $invoices->void($invoice, $data['reason'], Auth::user());

        return back()->with('success', "Invoice {$invoice->invoice_no} voided. Any payment on it was returned to the unit as prepayment.");
    }

    public function import(Request $request, StrataScheme $scheme, StrataOpeningBalanceImporter $importer)
    {
        if (!Gate::any(['super-admin', 'strata.import balances'])) return redirect()->back()->with('error', 'You have no permission.');
        $this->access->scheme($scheme);
        $data = $request->validate(['file' => ['required', 'file', 'mimes:csv,txt', 'max:2048'], 'as_of' => ['required', 'date_format:Y-m-d']]);
        $summary = $importer->import($scheme, $importer->parse($data['file']->getRealPath()), $data['as_of'], Auth::user());

        return redirect()->route('admin.strata.show', [$scheme, 'tab' => 'outstanding'])->with('success', sprintf(
            'Imported %d unit(s): %d opening invoice(s) totalling RM %s and %d prepayment(s) totalling RM %s.',
            $summary['accounts'], $summary['invoices'], number_format($summary['owed_cents'] / 100, 2),
            $summary['receipts'], number_format($summary['prepaid_cents'] / 100, 2)));
    }

    public function importTemplate(StrataScheme $scheme)
    {
        if (!Gate::any(['super-admin', 'strata.import balances'])) return redirect()->back()->with('error', 'You have no permission.');
        $this->access->scheme($scheme);
        $accounts = StrataUnitAccount::where('scheme_id', $scheme->id)->with('unit:id,unit_no,block')->get()
            ->sortBy(fn ($a) => $a->unit?->block.'|'.$a->unit?->unit_no, SORT_NATURAL);

        return response()->streamDownload(function () use ($accounts) {
            $out = fopen('php://output', 'w');
            fputcsv($out, StrataOpeningBalanceImporter::COLUMNS);
            foreach ($accounts as $account) {
                fputcsv($out, [$account->unit?->block, $account->unit?->unit_no, $account->account_no, $account->share_units, '', '', '']);
            }
            fclose($out);
        }, 'strata-opening-balances.csv', ['Content-Type' => 'text/csv']);
    }
}
