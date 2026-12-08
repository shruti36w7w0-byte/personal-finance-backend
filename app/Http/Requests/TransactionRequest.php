<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TransactionRequest extends FormRequest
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
                              ->whereNull('deleted_at');
                    }),
            ],

            'type' => [
                'required',
                Rule::in([
                    'income',
                    'expense',
                ]),
            ],

            'amount' => [
                'required',
                'numeric',
                'min:0.01',
                'max:999999999999.99',
            ],

            'transaction_date' => [
                'required',
                'date',
            ],

            'description' => [
                'nullable',
                'string',
                'max:255',
            ],

            'payment_mode' => [
                'required',
                Rule::in([
                    'cash',
                    'bank',
                    'credit_card',
                    'debit_card',
                    'upi',
                    'wallet',
                    'other',
                ]),
            ],

            'notes' => [
                'nullable',
                'string',
                'max:5000',
            ],

            'tags' => [
                'nullable',
                'array',
            ],

            'tags.*' => [
                'string',
                'max:50',
            ],
        ];
    }
}
