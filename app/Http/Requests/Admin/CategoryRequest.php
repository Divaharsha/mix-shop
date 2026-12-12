<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Concerns\TranslatableRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CategoryRequest extends FormRequest
{
    use TranslatableRules;

    protected function prepareForValidation(): void
    {
        $this->merge(['slug' => Str::slug((string) ($this->slug ?: data_get($this->name, 'en')))]);
    }

    public function rules(): array
    {
        return array_merge([
            'slug' => ['required', 'string', 'max:120', Rule::unique('categories', 'slug')->ignore($this->route('category')?->id)],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'is_active' => ['boolean'],
        ],
            $this->translatable('name', required: true, max: 120, tamilRequired: true),
            $this->translatable('description', max: 500),
        );
    }

    public function attributes(): array
    {
        return $this->translatableAttributes('name', 'Category name');
    }
}
