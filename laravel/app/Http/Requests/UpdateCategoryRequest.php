<?php

namespace App\Http\Requests;

use App\Models\Category;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Category $category */
        $category = $this->route('category');

        return $category
            && ! $category->isPredefined()
            && $category->user_id === $this->user()->id;
    }

    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'max:100'],
            'type' => ['sometimes', 'required', Rule::in(['income', 'expense'])],
            'icon' => ['sometimes', 'nullable', 'string', 'max:50'],
            'color' => ['sometimes', 'nullable', 'string', 'max:20', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                /** @var Category $category */
                $category = $this->route('category');
                $effectiveName = $this->input('name', $category->name);
                $effectiveType = $this->input('type', $category->type);

                if ($effectiveType !== $category->type) {
                    $hasLinkedRecords = $category->transactions()->withTrashed()->exists()
                        || $category->budgets()->exists();

                    if ($hasLinkedRecords) {
                        $validator->errors()->add(
                            'type',
                            'Cannot change category type because transactions or budgets already use it.'
                        );
                        return;
                    }
                }

                $exists = Category::availableFor($this->user()->id)
                    ->where('id', '!=', $category->id)
                    ->where('type', $effectiveType)
                    ->whereRaw('LOWER(name) = ?', [mb_strtolower($effectiveName)])
                    ->exists();

                if ($exists) {
                    $validator->errors()->add(
                        'name',
                        'A category with this name and type already exists.'
                    );
                }
            },
        ];
    }
}
