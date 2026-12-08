<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BudgetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        return [
            'category_id' => [
                'required',
                'integer',
                Rule::exists('categories', 'id')
                    ->where(function ($query) {
                        $query->where('user_id', auth()->id())
                              ->where('type', 'expense')
                              ->where('status', 'active');
                    }),
            ],

            'amount' => [
                'required',
                'numeric',
                'min:0.01',
                'max:9999999999.99',
            ],

            'month' => [
                'required',
                'integer',
                'between:1,12',
            ],

            'year' => [
                'required',
                'integer',
                'between:2000,2100',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'category_id.exists' =>
                'The selected category is not a valid active expense category.',

            'amount.min' =>
                'Budget amount must be greater than 0.',

            'month.between' =>
                'Month must be between 1 and 12.',

            'year.between' =>
                'Please enter a valid year.',
        ];
    }
}