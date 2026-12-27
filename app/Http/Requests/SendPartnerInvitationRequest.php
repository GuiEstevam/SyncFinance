<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class SendPartnerInvitationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Usuários autenticados podem convidar
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->email)) {
            $this->merge(['email' => Str::lower(trim($this->email))]);
        }
    }

    /**
     * Não verifica se a conta existe: a resposta não pode revelar quem usa o app.
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:255', function ($attribute, $value, $fail) {
                if ($value === Str::lower($this->user()->email)) {
                    $fail('Você não pode ser parceiro de si mesmo.');
                }
            }],
        ];
    }
}
