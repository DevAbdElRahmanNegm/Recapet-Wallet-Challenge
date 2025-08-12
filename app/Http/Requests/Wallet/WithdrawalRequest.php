<?php

namespace App\Http\Requests\Wallet;

use Illuminate\Foundation\Http\FormRequest;

class WithdrawalRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true; // Authorization is handled by middleware
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'amount' => [
                'required',
                'numeric',
                'min:0.01',
                'max:10000.00',
                'regex:/^\d+(\.\d{1,2})?$/', // Allow up to 2 decimal places
            ],
            'payment_method' => [
                'sometimes',
                'string',
                'max:255',
                'in:bank_transfer,paypal,stripe,check,other',
            ],
            'external_id' => [
                'sometimes',
                'string',
                'max:255',
                'unique:withdrawals,external_id',
            ],
            'notes' => [
                'sometimes',
                'string',
                'max:1000',
            ],
            'idempotency_key' => [
                'required',
                'string',
                'min:10',
                'max:255',
                'regex:/^[a-zA-Z0-9\-_]+$/',
            ],
        ];
    }

    /**
     * Get custom error messages for validation rules.
     */
    public function messages(): array
    {
        return [
            'amount.required' => 'The withdrawal amount is required.',
            'amount.numeric' => 'The withdrawal amount must be a valid number.',
            'amount.min' => 'The minimum withdrawal amount is $0.01.',
            'amount.max' => 'The maximum withdrawal amount is $10,000.00.',
            'amount.regex' => 'The withdrawal amount can have at most 2 decimal places.',
            'payment_method.in' => 'Please select a valid payment method.',
            'external_id.unique' => 'This external transaction ID has already been used.',
            'idempotency_key.required' => 'An idempotency key is required for this operation.',
            'idempotency_key.regex' => 'The idempotency key format is invalid.',
        ];
    }

    /**
     * Get custom attributes for validator errors.
     */
    public function attributes(): array
    {
        return [
            'amount' => 'withdrawal amount',
            'payment_method' => 'payment method',
            'external_id' => 'external transaction ID',
            'idempotency_key' => 'idempotency key',
        ];
    }

    /**
     * Get the withdrawal amount in cents.
     */
    public function getAmountCents(): int
    {
        return (int) round($this->input('amount') * 100);
    }
}
