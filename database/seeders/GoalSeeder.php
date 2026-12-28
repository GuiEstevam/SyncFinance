<?php

namespace Database\Seeders;

use App\Models\FinancialGoal;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use RuntimeException;

class GoalSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('GoalSeeder não pode ser executado em produção: ele grava metas fictícias.');
        }

        // Buscar usuários
        $joao = User::where('name', 'João Silva')->first();
        $maria = User::where('name', 'Maria Santos')->first();
        $testUser = User::where('email', 'test@example.com')->first();

        if (! $joao && ! $maria && ! $testUser) {
            $this->command->warn('Nenhum usuário encontrado. Execute primeiro o PartnerSetupSeeder ou crie usuários.');

            return;
        }

        $this->command->info('Criando metas financeiras de teste...');

        // Metas para João (se existir)
        if ($joao) {
            // Meta 1: Viagem para Europa (Alta prioridade, próxima do prazo)
            FinancialGoal::create([
                'name' => 'Viagem para Europa',
                'description' => 'Economizar para viagem de 15 dias pela Europa',
                'target_amount' => 15000.00,
                'current_amount' => 8500.00,
                'target_date' => Carbon::now()->addMonths(3),
                'status' => 'active',
                'priority' => 'high',
                'color' => '#3B82F6',
                'icon' => 'airplane',
                'user_id' => $joao->id,
                'contributions' => [
                    ['amount' => 2000.00, 'date' => Carbon::now()->subMonths(2)->format('Y-m-d')],
                    ['amount' => 3000.00, 'date' => Carbon::now()->subMonth()->format('Y-m-d')],
                    ['amount' => 3500.00, 'date' => Carbon::now()->subDays(15)->format('Y-m-d')],
                ],
            ]);

            // Meta 2: Reserva de Emergência (Média prioridade)
            FinancialGoal::create([
                'name' => 'Reserva de Emergência',
                'description' => 'Criar reserva de emergência equivalente a 6 meses de salário',
                'target_amount' => 30000.00,
                'current_amount' => 12000.00,
                'target_date' => Carbon::now()->addMonths(12),
                'status' => 'active',
                'priority' => 'medium',
                'color' => '#10B981',
                'icon' => 'shield-checkmark',
                'user_id' => $joao->id,
                'contributions' => [
                    ['amount' => 5000.00, 'date' => Carbon::now()->subMonths(3)->format('Y-m-d')],
                    ['amount' => 4000.00, 'date' => Carbon::now()->subMonths(2)->format('Y-m-d')],
                    ['amount' => 3000.00, 'date' => Carbon::now()->subMonth()->format('Y-m-d')],
                ],
            ]);

            // Meta 3: Notebook Novo (Baixa prioridade)
            FinancialGoal::create([
                'name' => 'Notebook Novo',
                'description' => 'Comprar notebook para trabalho',
                'target_amount' => 5000.00,
                'current_amount' => 3200.00,
                'target_date' => Carbon::now()->addMonths(6),
                'status' => 'active',
                'priority' => 'low',
                'color' => '#8B5CF6',
                'icon' => 'laptop',
                'user_id' => $joao->id,
                'contributions' => [
                    ['amount' => 1500.00, 'date' => Carbon::now()->subMonths(2)->format('Y-m-d')],
                    ['amount' => 1700.00, 'date' => Carbon::now()->subMonth()->format('Y-m-d')],
                ],
            ]);

            // Meta 4: Concluída (exemplo)
            FinancialGoal::create([
                'name' => 'Curso de Inglês',
                'description' => 'Pagar curso de inglês online',
                'target_amount' => 2000.00,
                'current_amount' => 2000.00,
                'target_date' => Carbon::now()->subMonth(),
                'status' => 'completed',
                'priority' => 'high',
                'color' => '#10B981',
                'icon' => 'school',
                'user_id' => $joao->id,
                'contributions' => [
                    ['amount' => 2000.00, 'date' => Carbon::now()->subMonth()->format('Y-m-d')],
                ],
            ]);
        }

        // Metas para Maria (se existir)
        if ($maria) {
            // Meta 1: Casa Própria (Alta prioridade)
            FinancialGoal::create([
                'name' => 'Entrada da Casa Própria',
                'description' => 'Economizar para entrada de financiamento imobiliário',
                'target_amount' => 50000.00,
                'current_amount' => 18000.00,
                'target_date' => Carbon::now()->addMonths(18),
                'status' => 'active',
                'priority' => 'high',
                'color' => '#EF4444',
                'icon' => 'home',
                'user_id' => $maria->id,
                'contributions' => [
                    ['amount' => 5000.00, 'date' => Carbon::now()->subMonths(6)->format('Y-m-d')],
                    ['amount' => 6000.00, 'date' => Carbon::now()->subMonths(4)->format('Y-m-d')],
                    ['amount' => 7000.00, 'date' => Carbon::now()->subMonths(2)->format('Y-m-d')],
                ],
            ]);

            // Meta 2: Carro (Média prioridade)
            FinancialGoal::create([
                'name' => 'Carro Novo',
                'description' => 'Comprar carro usado em bom estado',
                'target_amount' => 25000.00,
                'current_amount' => 8000.00,
                'target_date' => Carbon::now()->addMonths(8),
                'status' => 'active',
                'priority' => 'medium',
                'color' => '#3B82F6',
                'icon' => 'car',
                'user_id' => $maria->id,
                'contributions' => [
                    ['amount' => 3000.00, 'date' => Carbon::now()->subMonths(3)->format('Y-m-d')],
                    ['amount' => 2500.00, 'date' => Carbon::now()->subMonths(2)->format('Y-m-d')],
                    ['amount' => 2500.00, 'date' => Carbon::now()->subMonth()->format('Y-m-d')],
                ],
            ]);
        }

        // Metas para usuário de teste (se existir e não for João/Maria)
        if ($testUser && $testUser->email === 'test@example.com') {
            FinancialGoal::create([
                'name' => 'Meta de Teste',
                'description' => 'Meta criada para testes do sistema',
                'target_amount' => 10000.00,
                'current_amount' => 3500.00,
                'target_date' => Carbon::now()->addMonths(6),
                'status' => 'active',
                'priority' => 'medium',
                'color' => '#10B981',
                'icon' => 'target',
                'user_id' => $testUser->id,
                'contributions' => [
                    ['amount' => 1500.00, 'date' => Carbon::now()->subMonths(2)->format('Y-m-d')],
                    ['amount' => 2000.00, 'date' => Carbon::now()->subMonth()->format('Y-m-d')],
                ],
            ]);
        }

        $this->command->info('✅ Metas financeiras criadas com sucesso!');
    }
}
