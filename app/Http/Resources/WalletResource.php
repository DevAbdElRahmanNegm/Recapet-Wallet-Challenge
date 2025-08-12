<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WalletResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'balance' => [
                'cents' => $this->balance_cents,
                'dollars' => $this->balance,
                'formatted' => $this->getFormattedBalance(),
            ],
            'status' => $this->status,
            'is_active' => $this->isActive(),
            'is_suspended' => $this->isSuspended(),
            'is_closed' => $this->isClosed(),
            'user' => $this->when($this->relationLoaded('user'), function () {
                return new UserResource($this->user);
            }),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
