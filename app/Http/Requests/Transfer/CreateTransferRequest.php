<?php

namespace App\Http\Requests\Transfer;

use Illuminate\Foundation\Http\FormRequest;

class CreateTransferRequest extends FormRequest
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
            'receiver_wallet_id' => [
                'required',
                'integer',
                'exists:wallets,id',
                'different:sender_wallet_id', // Can't transfer to self
            ],
            'amount' => [
                'required',
                'numeric',
                'min:0.01',
                'max:10000.00',
                'regex:/^\d+(\.\d{1,2})?$/', // Allow up to 2 decimal places
            ],
            'description' => [
                'sometimes',
                'string',
                'max:500',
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
     * Configure the validator instance.
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            // Get the authenticated user's wallet ID
            $userWallet = auth()->user()->wallet;
            
            if (!$userWallet) {
                $validator->errors()->add('wallet', 'You do not have a wallet.');
                return;
            }

            // Set the sender wallet ID for validation
            $this->merge(['sender_wallet_id' => $userWallet->id]);

            // Check if trying to transfer to own wallet
            if ($this->input('receiver_wallet_id') == $userWallet->id) {
                $validator->errors()->add('receiver_wallet_id', 'You cannot transfer money to your own wallet.');
            }

            // Check if receiver wallet is active
            $receiverWallet = \App\Models\Wallet::find($this->input('receiver_wallet_id'));
            if ($receiverWallet && !$receiverWallet->isActive()) {
                $validator->errors()->add('receiver_wallet_id', 'The receiver wallet is not active.');
            }
        });
    }

    /**
     * Get custom error messages for validation rules.
     */
    public function messages(): array
    {
        return [
            'receiver_wallet_id.required' => 'The receiver wallet ID is required.',
            'receiver_wallet_id.integer' => 'The receiver wallet ID must be a valid number.',
            'receiver_wallet_id.exists' => 'The specified receiver wallet does not exist.',
            'receiver_wallet_id.different' => 'You cannot transfer money to your own wallet.',
            'amount.required' => 'The transfer amount is required.',
            'amount.numeric' => 'The transfer amount must be a valid number.',
            'amount.min' => 'The minimum transfer amount is $0.01.',
            'amount.max' => 'The maximum transfer amount is $10,000.00.',
            'amount.regex' => 'The transfer amount can have at most 2 decimal places.',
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
            'receiver_wallet_id' => 'receiver wallet',
            'amount' => 'transfer amount',
            'description' => 'transfer description',
            'idempotency_key' => 'idempotency key',
        ];
    }

    /**
     * Get the transfer amount in cents.
     */
    public function getAmountCents(): int
    {
        return (int) round($this->input('amount') * 100);
    }

    /**
     * Get the sender wallet ID.
     */
    public function getSenderWalletId(): int
    {
        return $this->input('sender_wallet_id');
    }
}
