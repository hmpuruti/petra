<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TransactionResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'        => $this->id,
            'mobile'    => $this->mobile,
            'amount'    => $this->amount,
            'cause_id' => $this->cause_id,
            'channel'   => $this->channel,
            'status'   => $this->status,
        ];
    }
}
