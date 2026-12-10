<?php

namespace App\Http\Requests;

use App\Models\Category;
use App\Models\Transaction;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateTransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Transaction $transaction */
        $transaction = $this->route('transaction');

        return $transaction && $transaction->user_id === $this->user()->id;
    }

    public function rules(): array
    {
        return [
            'category_id' => ['sometimes', 'required', 'integer'],
            'type' => ['sometimes', 'required', Rule::in(['income', 'expense'])],
            'amount' => ['sometimes', 'required', 'numeric', 'gt:0', 'max:9999999999999.99'],
            'transaction_date' => ['sometimes', 'required', 'date_format:Y-m-d'],
            'description' => ['sometimes', 'nullable', 'string', 'max:255'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                /** @var Transaction $transaction */
                $transaction = $this->route('transaction');
                $effectiveType = $this->input('type', $transaction->type);
                $effectiveCategoryId = $this->filled('category_id')
                    ? $this->integer('category_id')
                    : $transaction->category_id;

                $category = Category::availableFor($this->user()->id)
                    ->where('id', $effectiveCategoryId)
                    ->first();

                if (! $category) {
                    $validator->errors()->add('category_id', 'The selected category is invalid or not accessible.');
                    return;
                }

                if ($category->type !== $effectiveType) {
                    $validator->errors()->add(
                        'category_id',
                        "The selected category is for '{$category->type}', not '{$effectiveType}'."
                    );
                }
            },
        ];
    }
}
