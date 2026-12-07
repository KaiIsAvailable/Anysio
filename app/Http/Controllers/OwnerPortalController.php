<?php

namespace App\Http\Controllers;

use App\Services\OwnerPortalService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** The owner's own portal: their places, who rents them, and the bills they have to pay. */
class OwnerPortalController extends Controller
{
    public function __construct(private readonly OwnerPortalService $portal) {}

    public function dashboard(Request $request)
    {
        if (Gate::denies('owner-portal')) {
            return view('errors.403');
        }

        return view('ownerSide.dashboard', $this->portal->dashboard($request->user()));
    }

    public function properties(Request $request)
    {
        if (Gate::denies('owner-portal')) {
            return view('errors.403');
        }

        return view('ownerSide.properties.index', ['places' => $this->portal->places($request->user())]);
    }

    public function invoices(Request $request)
    {
        if (Gate::denies('owner-portal')) {
            return view('errors.403');
        }

        $owner = $request->user()->loadMissing('wallet');

        return view('ownerSide.invoices.index', [
            'invoices' => $this->portal->invoices($owner)->paginate(10)->onEachSide(1),
            'outstandingCents' => $this->portal->outstandingCents($owner),
            'walletCents' => (int) ($owner->wallet?->balance ?? 0),
        ]);
    }
}
