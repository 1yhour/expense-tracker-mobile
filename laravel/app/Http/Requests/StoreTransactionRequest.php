<?php

namespace App\Http\Requests;

use App\Models\Category;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreTransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'category_id' => ['required', 'integer'],
            'type' => ['required', Rule::in(['income', 'expense'])],
            'amount' => ['required', 'numeric', 'gt:0', 'max:9999999999999.99'],
            'transaction_date' => ['required', 'date_format:Y-m-d'],
            'description' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $category = Category::availableFor($this->user()->id)
                    ->where('id', $this->integer('category_id'))
                    ->first();

                if (! $category) {
                    $validator->errors()->add('category_id', 'The selected category is invalid or not accessible.');
                    return;
                }

                if ($category->type !== $this->input('type')) {
                    $validator->errors()->add(
                        'category_id',
                        "The selected category is for '{$category->type}', not '{$this->input('type')}'."
                    );
                }
            },
        ];
    }
}
