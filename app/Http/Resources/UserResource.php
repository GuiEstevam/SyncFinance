<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'profile_photo_url' => $this->profile_photo_url,
            'theme_preference' => $this->theme_preference,
            // Removido: email, email_verified_at, monthly_budget, auto_approve_limit, 
            // auto_approve_amount, partner_id, notification_preferences, two_factor_enabled
        ];
    }
}