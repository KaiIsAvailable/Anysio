<?php

namespace App\Http\Requests\Lease;

use App\Services\LeaseChargeService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Lease page > Modify Lease Charges. Business rules live in LeaseChargeService. */
class ModifyLeaseChargesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Permission and account ownership are checked in the controller.
    }

    protected function failedValidation(\Illuminate\Contracts\Validation\Validator $validator)
    {
        if ($this->expectsJson()) {
            throw new \Illuminate\Http\Exceptions\HttpResponseException(response()->json([
                'success' => false, 'message' => $validator->errors()->first(), 'errors' => $validator->errors()->messages(),
            ], 422));
        }
        parent::failedValidation($validator);
    }

    public function rules(): array
    {
        $kind = 'new_charges.*.kind';

        return [
            'reason' => ['required', 'string', 'min:5', 'max:1000'],

            'charges' => ['nullable', 'array', 'max:100'],
            'charges.*.description' => ['nullable', 'string', 'max:255'],
            'charges.*.amount' => ['nullable', 'numeric', 'gt:0', 'max:9999999'],
            'charges.*.effective_from' => ['nullable', 'date'],
            'charges.*.stop_after' => ['nullable', 'date'],
            'charges.*.remove' => ['nullable', 'boolean'],

            'new_charges' => ['nullable', 'array', 'max:20'],
            $kind => ['required', Rule::in([LeaseChargeService::KIND_DEPOSIT, LeaseChargeService::KIND_RECURRING, LeaseChargeService::KIND_ONE_TIME])],
            'new_charges.*.fee_type_id' => ['required', 'string'],
            'new_charges.*.amount' => ['required', 'numeric', 'gt:0', 'max:9999999'],
            'new_charges.*.description' => ['nullable', 'string', 'max:255'],
            'new_charges.*.frequency' => ['required_if:'.$kind.','.LeaseChargeService::KIND_RECURRING, 'nullable', Rule::in(['daily', 'weekly', 'monthly', 'yearly'])],
            'new_charges.*.effective_from' => ['required_if:'.$kind.','.LeaseChargeService::KIND_RECURRING, 'nullable', 'date'],
            'new_charges.*.deposit_mode' => ['required_if:'.$kind.','.LeaseChargeService::KIND_DEPOSIT, 'nullable',
                Rule::in([LeaseChargeService::DEPOSIT_BROUGHT_FORWARD, LeaseChargeService::DEPOSIT_BILL])],
            'new_charges.*.received_date' => ['required_if:new_charges.*.deposit_mode,'.LeaseChargeService::DEPOSIT_BROUGHT_FORWARD, 'nullable', 'date', 'before_or_equal:today'],
            'new_charges.*.reference' => ['nullable', 'string', 'max:100'],
        ];
    }

    public function attributes(): array
    {
        return [
            'reason' => 'reason for change',
            'new_charges.*.fee_type_id' => 'fee type',
            'new_charges.*.amount' => 'amount',
            'new_charges.*.frequency' => 'frequency',
            'new_charges.*.effective_from' => 'start date',
            'new_charges.*.deposit_mode' => 'deposit option',
            'new_charges.*.received_date' => 'date received',
            'charges.*.amount' => 'amount',
            'charges.*.effective_from' => 'effective from date',
            'charges.*.stop_after' => 'stop date',
        ];
    }
}
