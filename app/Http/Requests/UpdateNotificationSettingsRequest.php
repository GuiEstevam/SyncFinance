<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

class UpdateNotificationSettingsRequest extends FormRequest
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
            'email_transaction_created' => 'boolean',
            'email_transaction_approved' => 'boolean',
            'email_transaction_rejected' => 'boolean',
            'email_goal_upcoming' => 'boolean',
            'email_goal_achieved' => 'boolean',
            'email_partner_action' => 'boolean',
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'email_transaction_created.boolean' => 'A preferência de notificação deve ser verdadeira ou falsa.',
            'email_transaction_approved.boolean' => 'A preferência de notificação deve ser verdadeira ou falsa.',
            'email_transaction_rejected.boolean' => 'A preferência de notificação deve ser verdadeira ou falsa.',
            'email_goal_upcoming.boolean' => 'A preferência de notificação deve ser verdadeira ou falsa.',
            'email_goal_achieved.boolean' => 'A preferência de notificação deve ser verdadeira ou falsa.',
            'email_partner_action.boolean' => 'A preferência de notificação deve ser verdadeira ou falsa.',
        ];
    }
}
