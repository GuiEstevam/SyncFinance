<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class PartnerSetupSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('PartnerSetupSeeder não pode ser executado em produção: ele cria usuários com senha padrão.');
        }

        // Buscar ou criar usuários para teste
        // Usando updateOrCreate para garantir que a senha seja sempre atualizada
        $user1 = User::updateOrCreate(
            ['email' => 'usuario1@teste.com'],
            [
                'name' => 'João Silva',
                'password' => bcrypt('password'),
                'email_verified_at' => now(),
            ]
        );

        $user2 = User::updateOrCreate(
            ['email' => 'usuario2@teste.com'],
            [
                'name' => 'Maria Santos',
                'password' => bcrypt('password'),
                'email_verified_at' => now(),
            ]
        );

        // Vincular como parceiros
        $user1->update(['partner_id' => $user2->id]);
        $user2->update(['partner_id' => $user1->id]);

        // Configurar limites de auto-aprovação
        $user1->update([
            'auto_approve_limit' => true,
            'auto_approve_amount' => 50.00,
        ]);

        $user2->update([
            'auto_approve_limit' => true,
            'auto_approve_amount' => 100.00,
        ]);

        $this->command->info('✅ Usuários configurados como parceiros:');
        $this->command->info("   👤 {$user1->name} ({$user1->email}) - Limite: R$ 50,00");
        $this->command->info("   👤 {$user2->name} ({$user2->email}) - Limite: R$ 100,00");
        $this->command->info('   🔗 Parceiros vinculados com sucesso!');
    }
}
