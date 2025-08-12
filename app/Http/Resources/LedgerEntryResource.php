<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LedgerEntryResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'wallet_id' => $this->wallet_id,
            'type' => $this->type,
            'amount' => [
                'cents' => $this->amount_cents,
                'dollars' => $this->amount,
                'formatted' => $this->getFormattedAmount(),
            ],
            'balance_after' => [
                'cents' => $this->balance_after_cents,
                'dollars' => $this->balance_after,
                'formatted' => $this->getFormattedBalanceAfter(),
            ],
            'reference_type' => $this->reference_type,
            'reference_id' => $this->reference_id,
            'description' => $this->description,
            'metadata' => $this->metadata,
            'wallet' => $this->when($this->relationLoaded('wallet'), function () {
                return new WalletResource($this->wallet);
            }),
            'reference' => $this->when($this->relationLoaded('reference'), function () {
                return $this->reference;
            }),
            'created_at' => $this->created_at,
        ];
    }
}
