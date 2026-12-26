<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

class UpdateGoalRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return Auth::check();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => 'sometimes|required|string|max:255',
            'description' => 'nullable|string|max:1000',
            'target_amount' => 'sometimes|required|numeric|min:0.01',
            'target_date' => 'nullable|date',
            'status' => 'sometimes|required|in:active,paused,completed,cancelled',
            'priority' => 'sometimes|required|in:low,medium,high',
            'color' => 'nullable|string|regex:/^#[0-9A-Fa-f]{6}$/',
            // Nome de ícone do Ionicons; emoji não entra
            'icon' => ['nullable', 'string', 'max:50', 'regex:/\A[a-z0-9-]+\z/'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'name.required' => 'O nome da meta é obrigatório.',
            'name.max' => 'O nome não pode ter mais de 255 caracteres.',
            'description.max' => 'A descrição não pode ter mais de 1000 caracteres.',
            'target_amount.required' => 'O valor alvo é obrigatório.',
            'target_amount.numeric' => 'O valor alvo deve ser um número.',
            'target_amount.min' => 'O valor alvo deve ser maior que zero.',
            'target_date.date' => 'A data alvo deve ser válida.',
            'status.required' => 'O status é obrigatório.',
            'status.in' => 'O status deve ser ativo, pausado, concluído ou cancelado.',
            'priority.required' => 'A prioridade é obrigatória.',
            'priority.in' => 'A prioridade deve ser baixa, média ou alta.',
            'color.regex' => 'A cor deve estar no formato hexadecimal (#RRGGBB).',
            'icon.regex' => 'Escolha um ícone da lista.',
            'icon.max' => 'O ícone não pode ter mais de 50 caracteres.',
        ];
    }
}
