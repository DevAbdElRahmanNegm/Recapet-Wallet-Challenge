<?php

namespace App\Http\Resources\Wallet;

use App\Http\Resources\WalletResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DepositResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'wallet_id' => $this->wallet_id,
            'amount' => [
                'cents' => $this->amount_cents,
                'dollars' => $this->amount,
                'formatted' => $this->getFormattedAmount(),
            ],
            'status' => $this->status,
            'payment_method' => $this->payment_method,
            'external_id' => $this->external_id,
            'notes' => $this->notes,
            'metadata' => $this->metadata,
            'processed_at' => $this->processed_at,
            'wallet' => $this->when($this->relationLoaded('wallet'), function () {
                return new WalletResource($this->wallet);
            }),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
