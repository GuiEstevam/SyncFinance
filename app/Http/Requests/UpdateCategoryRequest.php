<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCategoryRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('category'));
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'in:income,expense', function (string $attribute, mixed $value, \Closure $fail) {
                $category = $this->route('category');

                if ($value !== $category->type && $category->transactions()->exists()) {
                    $fail('Não é possível mudar o tipo de uma categoria que possui transações.');
                }
            }],
            'color' => ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'icon' => ['nullable', 'string', 'max:50'],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'name.required' => 'O nome da categoria é obrigatório.',
            'name.max' => 'O nome da categoria não pode ter mais de 255 caracteres.',
            'type.required' => 'O tipo da categoria é obrigatório.',
            'type.in' => 'O tipo deve ser "receita" ou "despesa".',
            'color.required' => 'A cor da categoria é obrigatória.',
            'color.regex' => 'A cor deve estar no formato hexadecimal (#RRGGBB).',
            'icon.max' => 'O nome do ícone não pode ter mais de 50 caracteres.',
            'description.max' => 'A descrição não pode ter mais de 500 caracteres.',
            'is_active.boolean' => 'O status ativo deve ser verdadeiro ou falso.',
        ];
    }
}
