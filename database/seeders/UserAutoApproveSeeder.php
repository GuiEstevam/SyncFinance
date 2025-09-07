<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\User;

class UserAutoApproveSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Configurar primeiro usuário com limite de auto-aprovação de R$ 50,00
        $user1 = User::first();
        if ($user1) {
            $user1->update([
                'auto_approve_limit' => true,
                'auto_approve_amount' => 50.00,
            ]);
            $this->command->info("Usuário '{$user1->name}' configurado com limite de auto-aprovação: R$ 50,00");
        }

        // Configurar segundo usuário com limite de auto-aprovação de R$ 100,00
        $user2 = User::skip(1)->first();
        if ($user2) {
            $user2->update([
                'auto_approve_limit' => true,
                'auto_approve_amount' => 100.00,
            ]);
            $this->command->info("Usuário '{$user2->name}' configurado com limite de auto-aprovação: R$ 100,00");
        }
    }
}