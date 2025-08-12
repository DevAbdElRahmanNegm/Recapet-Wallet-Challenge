<?php

namespace App\Http\Resources\Transfer;

use App\Http\Resources\WalletResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TransferResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'sender_wallet_id' => $this->sender_wallet_id,
            'receiver_wallet_id' => $this->receiver_wallet_id,
            'amount' => [
                'cents' => $this->amount_cents,
                'dollars' => $this->amount,
                'formatted' => $this->getFormattedAmount(),
            ],
            'fee' => [
                'cents' => $this->fee_cents,
                'dollars' => $this->fee,
                'formatted' => $this->getFormattedFee(),
            ],
            'total_amount' => [
                'cents' => $this->amount_cents + $this->fee_cents,
                'dollars' => $this->total_amount,
                'formatted' => $this->getFormattedTotalAmount(),
            ],
            'status' => $this->status,
            'description' => $this->description,
            'failure_reason' => $this->failure_reason,
            'metadata' => $this->metadata,
            'processed_at' => $this->processed_at,
            'sender_wallet' => $this->when($this->relationLoaded('senderWallet'), function () {
                return new WalletResource($this->senderWallet);
            }),
            'receiver_wallet' => $this->when($this->relationLoaded('receiverWallet'), function () {
                return new WalletResource($this->receiverWallet);
            }),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
