<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Laravel\Fortify\Features;

class UserResource extends JsonResource
{
    /**
     * Dados do próprio usuário autenticado (props globais do Inertia).
     * Contém e-mail: não use para expor outro usuário, nem o parceiro.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'email_verified_at' => $this->email_verified_at,
            'profile_photo_path' => $this->profile_photo_path,
            'profile_photo_url' => $this->profile_photo_url,
            'theme_preference' => $this->theme_preference,
            // Mesmo critério do Jetstream: ligado já com o segredo gerado, pois o formulário
            // só mostra o QR Code e a confirmação assim. Configuração abandonada é desfeita
            // pelo Jetstream ao reabrir o perfil.
            'two_factor_enabled' => Features::enabled(Features::twoFactorAuthentication())
                && ! is_null($this->two_factor_secret),
        ];
    }
}
