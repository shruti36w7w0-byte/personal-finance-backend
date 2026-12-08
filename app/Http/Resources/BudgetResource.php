<?php

namespace App\Http\Resources;

use App\Services\BudgetService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BudgetResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $status = app(BudgetService::class)
            ->calculateStatus($this->resource);

        return [
            'id' => $this->id,

            'category' => [
                'id' => $this->category?->id,
                'name' => $this->category?->name,
                'type' => $this->category?->type,
            ],

            'month' => $this->month,

            'year' => $this->year,

            'budget_amount' => $status['budget_amount'],

            'actual_amount' => $status['actual_amount'],

            'remaining_amount' => $status['remaining_amount'],

            'usage_percentage' => $status['usage_percentage'],

            'status' => $status['status'],

            'created_at' => $this->created_at?->toISOString(),

            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}