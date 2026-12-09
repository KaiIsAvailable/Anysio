<?php

namespace App\Http\Controllers;

use App\Http\Requests\Lease\ModifyLeaseChargesRequest;
use App\Models\{Invoice, Lease};
use App\Services\LeaseChargeService;
use Illuminate\Support\Facades\{Auth, Gate};
use Illuminate\Validation\ValidationException;

/** Lease page > Modify Lease (current term). */
class LeaseChargeController extends Controller
{
    public function update(ModifyLeaseChargesRequest $request, Lease $lease, LeaseChargeService $service)
    {
        $issuer = get_effective_user();
        if ((Gate::denies('super-admin') && Gate::denies('leases.modify lease'))
            || !$issuer || !Invoice::statementLeases(Auth::id(), $issuer->id, Gate::allows('super-admin'))->whereKey($lease->id)->exists()) {
            return $request->expectsJson()
                ? response()->json(['success' => false, 'message' => 'You have no permission.'], 403)
                : redirect()->back()->with('error', 'You have no permission.');
        }

        try {
            $service->modify($lease, $issuer, $request->safe()->only(['start_date', 'end_date', 'document_id']), $request->validated('charges') ?? [], $request->validated('new_charges') ?? [], $request->validated('reason'));
        } catch (ValidationException $exception) {
            if (!$request->expectsJson()) throw $exception;
            return response()->json(['success' => false, 'message' => collect($exception->errors())->flatten()->first(),
                'errors' => $exception->errors()], 422);
        }

        session()->flash('success', 'Lease updated.');

        return $request->expectsJson()
            ? response()->json(['success' => true, 'message' => 'Lease updated.'])
            : redirect()->back();
    }
}
