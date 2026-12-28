<?php

namespace App\Http\Requests;

use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/**
 * Quem aprova envia o que viu na tela; o serviço compara com o registro antes de gravar.
 */
class ApproveTransactionRequest extends FormRequest
{
    /**
     * Autoriza antes de validar, mantendo o motivo dado pela policy.
     */
    public function authorize(): Response
    {
        return Gate::inspect('approve', $this->route('transaction'));
    }

    /**
     * @return array<string, string>
     */
    public function rules(): array
    {
        return [
            'amount' => 'required|numeric|decimal:0,2',
            'type' => 'required|in:income,expense',
            'date' => 'required|date',
            'category_id' => 'present|nullable|integer',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $message = 'Não foi possível conferir os dados da transação. Atualize a tela e tente novamente.';

        return [
            'amount.*' => $message,
            'type.*' => $message,
            'date.*' => $message,
            'category_id.*' => $message,
        ];
    }
}
