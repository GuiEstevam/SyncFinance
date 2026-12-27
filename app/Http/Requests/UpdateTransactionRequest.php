<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class UpdateTransactionRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        // Autoriza antes de validar: as regras dependem dos dados da transação
        return Auth::check() && $this->user()->can('update', $this->route('transaction'));
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $type = $this->input('type');
        $userId = $this->user()->id;
        $currentCategoryId = $this->route('transaction')->category_id;

        return [
            'description' => 'required|string|max:255',
            'amount' => 'required|numeric|min:0.01',
            'type' => 'required|in:income,expense',
            // Global ou própria e ativa, ou a que a transação já usa; sempre do mesmo tipo
            'category_id' => [
                'bail',
                'required',
                'integer',
                Rule::exists('categories', 'id')->where(fn ($query) => $query
                    ->where('type', is_string($type) ? $type : '')
                    ->where(fn ($allowed) => $allowed
                        ->where('id', $currentCategoryId)
                        ->orWhere(fn ($available) => $available
                            ->where('is_active', true)
                            ->where(fn ($owner) => $owner
                                ->whereNull('user_id')
                                ->orWhere('user_id', $userId))))),
            ],
            'date' => 'required|date|before_or_equal:today',
            'notes' => 'nullable|string|max:1000',
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'description.required' => 'A descrição é obrigatória.',
            'description.max' => 'A descrição não pode ter mais de 255 caracteres.',
            'amount.required' => 'O valor é obrigatório.',
            'amount.numeric' => 'O valor deve ser um número.',
            'amount.min' => 'O valor deve ser maior que zero.',
            'type.required' => 'O tipo é obrigatório.',
            'type.in' => 'O tipo deve ser receita ou despesa.',
            'category_id.required' => 'A categoria é obrigatória.',
            'category_id.integer' => 'A categoria selecionada é inválida.',
            'category_id.exists' => 'A categoria selecionada não está disponível para este tipo de transação.',
            'date.required' => 'A data é obrigatória.',
            'date.date' => 'A data deve ser válida.',
            'date.before_or_equal' => 'A data não pode ser futura.',
            'notes.max' => 'As observações não podem ter mais de 1000 caracteres.',
        ];
    }
}
