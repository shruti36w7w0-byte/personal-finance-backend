<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Crypt;

class TransactionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $notes = null;

        if (!empty($this->encrypted_notes)) {
            try {
                $notes = Crypt::decryptString(
                    $this->encrypted_notes
                );
            } catch (\Throwable $e) {
                $notes = null;
            }
        }

        return [
            'id' => $this->id,

            'category' => [
                'id' => $this->category?->id,
                'name' => $this->category?->name,
                'type' => $this->category?->type,
            ],

            'type' => $this->type,

            'amount' => $this->amount,

            'transaction_date' => $this->transaction_date
                ? $this->transaction_date->format('Y-m-d')
                : null,

            'description' => $this->description,

            'payment_mode' => $this->payment_mode,

            'notes' => $notes,

            'tags' => $this->tags,

            'created_at' => $this->created_at,

            'updated_at' => $this->updated_at,
        ];
    }
}