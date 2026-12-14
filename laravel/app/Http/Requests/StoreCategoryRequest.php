<?php

namespace App\Http\Requests;

use App\Models\Category;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'type' => ['required', Rule::in(['income', 'expense'])],
            'icon' => ['nullable', 'string', 'max:50'],
            'color' => ['nullable', 'string', 'max:20', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $exists = Category::availableFor($this->user()->id)
                    ->where('type', $this->input('type'))
                    ->whereRaw('LOWER(name) = ?', [mb_strtolower($this->input('name'))])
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
