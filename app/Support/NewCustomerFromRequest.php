<?php

namespace App\Support;

use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

/**
 * DGPS / Drone wizard step 1: "New customer" mode.
 * When the user types the customer details instead of a Customer Unique ID,
 * the customer is created (or an existing one with the same ID / mobile is
 * reused) and its id is put into the request as customer_id.
 * Errors are returned per field (new_*), shown under the inputs.
 */
class NewCustomerFromRequest
{
    public static function apply(Request $request): void
    {
        if ($request->input('customer_mode') !== 'new') {
            return;
        }
        $mobileRule = ['regex:/^[6-9][0-9]{9}$/'];
        $data = $request->validate([
            'new_customer_name'      => 'required|string|min:2|max:255',
            'new_company_name'       => 'nullable|string|max:255',
            'new_mimas_no'           => ['nullable', 'string', 'max:50', Rule::unique('customers', 'mimas_no')->whereNull('deleted_at')],
            'new_mobile'             => array_merge(['required'], $mobileRule),
            'new_email'              => 'nullable|email|max:255',
            'new_secondary_name'     => 'nullable|string|max:255',
            'new_secondary_mobile'   => array_merge(['nullable', 'different:new_mobile'], $mobileRule),
            'new_address'            => 'nullable|string|max:500',
        ], [
            'new_customer_name.required' => 'Enter the customer name.',
            'new_mobile.required'        => 'Enter the mobile number.',
            'new_mobile.regex'           => 'Mobile must be 10 digits and start with 6, 7, 8 or 9.',
            'new_secondary_mobile.regex' => 'Mobile must be 10 digits and start with 6, 7, 8 or 9.',
            'new_secondary_mobile.different' => 'Secondary mobile must be different from the primary mobile.',
            'new_mimas_no.unique'        => 'This Customer Unique ID already exists. Use "Existing customer" and type it there.',
            'new_email.email'            => 'Enter a valid email address.',
        ]);

        // the same person already registered with this mobile: reuse, do not duplicate
        $customer = Customer::where('mobile_num', $data['new_mobile'])
            ->where('customer_name', trim($data['new_customer_name']))
            ->first();

        if (!$customer) {
            $mimas = trim((string) ($data['new_mimas_no'] ?? '')) !== ''
                ? strtoupper(trim($data['new_mimas_no']))
                : 'MMS-' . strtoupper(uniqid());
            $customer = Customer::create([
                'customer_name'            => trim($data['new_customer_name']),
                'company_name'             => ($data['new_company_name'] ?? '') !== '' ? trim($data['new_company_name']) : null,
                'mimas_no'                 => $mimas,
                'mobile_num'               => $data['new_mobile'],
                'email'                    => $data['new_email'] ?? null,
                'secondary_contact_person' => $data['new_secondary_name'] ?? null,
                'secondary_mobile_num'     => $data['new_secondary_mobile'] ?? null,
                'address'                  => $data['new_address'] ?? null,
                'status'                   => 1,
                'created_by'               => Auth::id(),
            ]);
        }

        $request->merge(['customer_id' => $customer->id, 'customer_mode' => 'existing']);
    }
}
