<?php

namespace App\Http\Requests;

use App\Models\Category;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class TransactionIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:255'],
            'type' => ['nullable', Rule::in(['income', 'expense'])],
            'category_id' => ['nullable', 'integer', 'min:1'],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                if (
                    $this->filled('date_from')
                    && $this->filled('date_to')
                    && $this->input('date_from') > $this->input('date_to')
                ) {
                    $validator->errors()->add(
                        'date_to',
                        'The end date must be after or equal to the start date.'
                    );
                }

                if ($this->filled('category_id')) {
                    $categoryExists = Category::availableFor($this->user()->id)
                        ->whereKey($this->integer('category_id'))
                        ->exists();

                    if (! $categoryExists) {
                        $validator->errors()->add(
                            'category_id',
                            'The selected category is invalid or not accessible.'
                        );
                    }
                }
            },
        ];
    }
}
