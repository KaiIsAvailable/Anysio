<?php

namespace App\Http\Controllers\Strata;

use App\Http\Controllers\Controller;
use App\Models\Property;
use App\Models\Strata\{StrataChargeRate, StrataInvoice, StrataReceipt, StrataScheme, StrataUnitAccount};
use App\Models\User;
use App\Services\Strata\{StrataAccess, StrataBillingService, StrataSetupService, StrataStatementService};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth, Gate};
use Illuminate\Validation\Rule;

class StrataController extends Controller
{
    public const TABS = ['units', 'rates', 'billing', 'invoices', 'receipts', 'outstanding', 'import'];

    public function __construct(private StrataAccess $access) {}

    public function index()
    {
        if (!Gate::any(['super-admin', 'strata.tab'])) return view('errors.403');
        $manager = $this->access->manager();
        $schemes = StrataScheme::forManager($manager)->with(['property:id,name', 'manager:id,name'])->withCount('unitAccounts')
            ->orderBy('name')->paginate(20);
        $properties = Gate::any(['super-admin', 'strata.manage setup'])
            ? Property::query()->when($manager->role !== User::ROLE_ADMIN, fn ($q) => $q->forManagement($manager))
                ->whereNotIn('id', StrataScheme::select('property_id'))->orderBy('name')->get(['id', 'name'])
            : collect();

        return view('strata.index', compact('schemes', 'properties'));
    }

    public function store(Request $request, StrataSetupService $setup)
    {
        if (!Gate::any(['super-admin', 'strata.manage setup'])) return redirect()->back()->with('error', 'You have no permission.');
        $manager = $this->access->manager();
        $data = $request->validate([
            'property_id' => ['required', 'ulid'], 'name' => ['required', 'string', 'max:255'],
            'body_type' => ['required', Rule::in(array_keys(StrataScheme::BODY_TYPES))],
            'registration_no' => ['nullable', 'string', 'max:100'], 'due_days' => ['required', 'integer', 'min:0', 'max:365'],
        ]);
        $scheme = $setup->createScheme($manager, $data, Auth::user());

        return redirect()->route('admin.strata.show', $scheme)->with('success', 'Strata building set up. Add share units and charge rates next.');
    }

    public function show(Request $request, StrataScheme $scheme, StrataBillingService $billing, StrataStatementService $statements)
    {
        if (!Gate::any(['super-admin', 'strata.tab'])) return view('errors.403');
        $this->access->scheme($scheme);
        $tab = in_array($request->query('tab'), self::TABS, true) ? $request->query('tab') : 'units';
        $scheme->load('property:id,name', 'manager:id,name');
        $data = compact('scheme', 'tab');

        $data += match ($tab) {
            'units' => ['accounts' => StrataUnitAccount::where('scheme_id', $scheme->id)->with(['unit:id,unit_no,block,floor,sqft,owner_id', 'unit.owner:id,name', 'unit.owners:id,name'])
                ->get()->sortBy(fn ($a) => $a->unit?->block.'|'.$a->unit?->unit_no, SORT_NATURAL)->values()],
            'rates' => ['rates' => StrataChargeRate::where('scheme_id', $scheme->id)->orderBy('code')->orderByDesc('effective_from')->get()],
            'billing' => ['month' => $this->month($request), 'preview' => $request->filled('month') ? $billing->preview($scheme, $this->month($request)) : null],
            'invoices' => ['invoices' => StrataInvoice::where('scheme_id', $scheme->id)->with('unitAccount.unit:id,unit_no,block')
                ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
                ->when(trim((string) $request->query('search')) !== '', fn ($q) => $q->where(fn ($w) => $w
                    ->where('invoice_no', 'like', '%'.trim($request->query('search')).'%')->orWhere('bill_to_name', 'like', '%'.trim($request->query('search')).'%')))
                ->orderByDesc('issue_date')->orderByDesc('invoice_no')->paginate(50)->withQueryString()],
            'receipts' => ['receipts' => StrataReceipt::where('scheme_id', $scheme->id)->with('unitAccount.unit:id,unit_no,block')
                ->when(trim((string) $request->query('search')) !== '', fn ($q) => $q->where(fn ($w) => $w
                    ->where('receipt_no', 'like', '%'.trim($request->query('search')).'%')->orWhere('received_from', 'like', '%'.trim($request->query('search')).'%')
                    ->orWhere('reference', 'like', '%'.trim($request->query('search')).'%')))
                ->orderByDesc('received_on')->orderByDesc('receipt_no')->paginate(50)->withQueryString()],
            'outstanding' => ['outstanding' => $statements->outstanding($scheme, $request->query('search'))],
            'import' => [],
        };

        return view('strata.show', $data);
    }

    public function syncUnits(StrataScheme $scheme, StrataSetupService $setup)
    {
        if (!Gate::any(['super-admin', 'strata.manage setup'])) return redirect()->back()->with('error', 'You have no permission.');
        $this->access->scheme($scheme);
        $count = $setup->syncUnits($scheme);

        return back()->with('success', $count ? "{$count} new unit(s) added to billing." : 'All units already have a billing account.');
    }

    public function updateUnits(Request $request, StrataScheme $scheme, StrataSetupService $setup)
    {
        if (!Gate::any(['super-admin', 'strata.manage setup'])) return redirect()->back()->with('error', 'You have no permission.');
        $this->access->scheme($scheme);
        $rows = json_decode((string) $request->input('rows'), true);
        validator(['rows' => $rows], [
            'rows' => ['required', 'array', 'max:5000'], 'rows.*.id' => ['required', 'ulid'],
            'rows.*.account_no' => ['nullable', 'string', 'max:50'], 'rows.*.share_units' => ['nullable', 'numeric', 'min:0', 'max:99999999', 'decimal:0,4'],
            'rows.*.billing_starts_on' => ['nullable', 'date_format:Y-m-d'], 'rows.*.is_active' => ['required', 'boolean'],
        ])->validate();
        $changed = $setup->updateAccounts($scheme, $rows);

        return back()->with('success', "{$changed} unit account(s) updated.");
    }

    public function storeRate(Request $request, StrataScheme $scheme, StrataSetupService $setup)
    {
        if (!Gate::any(['super-admin', 'strata.manage setup'])) return redirect()->back()->with('error', 'You have no permission.');
        $this->access->scheme($scheme);
        $data = $request->validate([
            'code' => ['required', Rule::in(array_keys(StrataChargeRate::CODES))], 'name' => ['required', 'string', 'max:100'],
            'fund' => ['required', Rule::in(array_keys(StrataChargeRate::FUNDS))], 'basis' => ['required', Rule::in(array_keys(StrataChargeRate::BASES))],
            'rate' => ['required', 'numeric', 'gt:0', 'max:9999999', 'decimal:0,4'], 'effective_from' => ['required', 'date_format:Y-m-d'],
        ]);
        $setup->addRate($scheme, $data, Auth::user());

        return redirect()->route('admin.strata.show', [$scheme, 'tab' => 'rates'])->with('success', 'Charge rate saved. Bills already issued keep their old rate.');
    }

    private function month(Request $request): string
    {
        $month = (string) $request->query('month', now()->format('Y-m'));
        return preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month) ? $month : now()->format('Y-m');
    }
}
