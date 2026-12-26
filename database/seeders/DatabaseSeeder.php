<?php

namespace Database\Seeders;

use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * Este seeder cria um ambiente completo de teste com:
     * - Categorias padrão
     * - Usuários de teste (João Silva e Maria Santos como parceiros + usuário básico)
     * - Transações de teste (últimos 6 meses)
     * - Metas financeiras de exemplo
     *
     * Em produção apenas o CategorySeeder é executado.
     */
    public function run(): void
    {
        $this->command->info('🌱 Iniciando seeders...');
        $this->command->newLine();

        // 1. Criar categorias padrão
        $this->command->info('📁 Criando categorias...');
        $this->call([
            CategorySeeder::class,
        ]);
        $this->command->info('✅ Categorias criadas!');
        $this->command->newLine();

        // Em produção, para aqui: os passos seguintes criam usuários com senha padrão e dados fictícios
        if (app()->isProduction()) {
            $this->command->warn('Ambiente de produção: apenas as categorias padrão foram criadas. Usuários e dados de teste não são criados.');

            return;
        }

        // 2. Criar usuários de teste
        $this->command->info('👥 Criando usuários de teste...');
        $this->call([
            PartnerSetupSeeder::class,
        ]);

        // Criar usuário básico de teste (se não existir)
        // Usando updateOrCreate para garantir que a senha seja sempre atualizada
        User::updateOrCreate(
            ['email' => 'test@example.com'],
            [
                'name' => 'Test User',
                'password' => bcrypt('password'),
                'email_verified_at' => now(),
                'theme_preference' => 'feminine',
            ]
        );
        $this->command->info('✅ Usuários criados!');
        $this->command->newLine();

        // 3. Criar transações de teste para dashboard
        $this->command->info('💰 Criando transações de teste...');
        $this->call([
            DashboardTestDataSeeder::class,
        ]);
        $this->command->info('✅ Transações criadas!');
        $this->command->newLine();

        // 4. Criar metas financeiras de teste
        $this->command->info('🎯 Criando metas financeiras...');
        $this->call([
            GoalSeeder::class,
        ]);
        $this->command->info('✅ Metas criadas!');
        $this->command->newLine();

        $this->command->info('🎉 Seeders concluídos com sucesso!');
        $this->command->newLine();
        $this->command->info('📋 Usuários disponíveis para teste:');
        $this->command->info('   👤 João Silva - usuario1@teste.com / password');
        $this->command->info('   👤 Maria Santos - usuario2@teste.com / password');
        $this->command->info('   👤 Test User - test@example.com / password');
        $this->command->newLine();
        $this->command->info('💡 Dica: João e Maria estão vinculados como parceiros!');
    }
}
