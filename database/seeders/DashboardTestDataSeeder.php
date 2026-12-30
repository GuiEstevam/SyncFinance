<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use RuntimeException;

class DashboardTestDataSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('DashboardTestDataSeeder não pode ser executado em produção: ele apaga transações e vincula usuários como parceiros.');
        }

        // Buscar usuários João e Maria
        $joao = User::where('name', 'João Silva')->first();
        $maria = User::where('name', 'Maria Santos')->first();

        if (! $joao || ! $maria) {
            $this->command->error('Usuários João e Maria não encontrados. Execute primeiro o UserSeeder.');

            return;
        }

        // Configurar parceiros
        $joao->update(['partner_id' => $maria->id]);
        $maria->update(['partner_id' => $joao->id]);

        // Buscar categorias (usar as que existem)
        $incomeCategory = Category::where('type', 'income')->first();
        $expenseCategory = Category::where('type', 'expense')->first();

        if (! $incomeCategory || ! $expenseCategory) {
            $this->command->error('Categorias não encontradas. Execute primeiro o CategorySeeder.');

            return;
        }

        // Limpar transações existentes dos usuários
        Transaction::where('created_by', $joao->id)->delete();
        Transaction::where('created_by', $maria->id)->delete();

        $this->command->info('Criando dados de teste para o dashboard...');

        // Dados do mês atual (Dezembro 2024)
        $this->createCurrentMonthData($joao, $maria, $incomeCategory, $expenseCategory);

        // Dados do mês anterior (Novembro 2024)
        $this->createPreviousMonthData($joao, $maria, $incomeCategory, $expenseCategory);

        // Dados de meses anteriores para tendências
        $this->createHistoricalData($joao, $maria, $incomeCategory, $expenseCategory);

        $this->command->info('✅ Dados de teste criados com sucesso!');
        $this->command->info('Usuários: João Silva e Maria Santos');
        $this->command->info('Período: Últimos 6 meses com dados variados');
    }

    private function createCurrentMonthData($joao, $maria, $incomeCategory, $expenseCategory)
    {
        $currentMonth = Carbon::now();

        // João - Receitas do mês atual
        Transaction::create([
            'description' => 'Salário João',
            'amount' => 5000.00,
            'type' => 'income',
            'status' => 'approved',
            'date' => $currentMonth->copy()->day(5),
            'category_id' => $incomeCategory->id,
            'created_by' => $joao->id,
            'approved_by' => $joao->id,
            'approved_at' => now(),
            'auto_approved' => true,
        ]);

        // João - Despesas do mês atual
        Transaction::create([
            'description' => 'Supermercado João',
            'amount' => 350.00,
            'type' => 'expense',
            'status' => 'approved',
            'date' => $currentMonth->copy()->day(10),
            'category_id' => $expenseCategory->id,
            'created_by' => $joao->id,
            'approved_by' => $maria->id,
            'approved_at' => now(),
            'auto_approved' => false,
        ]);

        Transaction::create([
            'description' => 'Restaurante João',
            'amount' => 120.00,
            'type' => 'expense',
            'status' => 'pending',
            'date' => $currentMonth->copy()->day(15),
            'category_id' => $expenseCategory->id,
            'created_by' => $joao->id,
        ]);

        // Maria - Receitas do mês atual
        Transaction::create([
            'description' => 'Salário Maria',
            'amount' => 4500.00,
            'type' => 'income',
            'status' => 'approved',
            'date' => $currentMonth->copy()->day(7),
            'category_id' => $incomeCategory->id,
            'created_by' => $maria->id,
            'approved_by' => $maria->id,
            'approved_at' => now(),
            'auto_approved' => true,
        ]);

        // Maria - Despesas do mês atual
        Transaction::create([
            'description' => 'Farmácia Maria',
            'amount' => 85.00,
            'type' => 'expense',
            'status' => 'approved',
            'date' => $currentMonth->copy()->day(12),
            'category_id' => $expenseCategory->id,
            'created_by' => $maria->id,
            'approved_by' => $joao->id,
            'approved_at' => now(),
            'auto_approved' => false,
        ]);

        Transaction::create([
            'description' => 'Roupas Maria',
            'amount' => 280.00,
            'type' => 'expense',
            'status' => 'pending',
            'date' => $currentMonth->copy()->day(20),
            'category_id' => $expenseCategory->id,
            'created_by' => $maria->id,
        ]);
    }

    private function createPreviousMonthData($joao, $maria, $incomeCategory, $expenseCategory)
    {
        $previousMonth = Carbon::now()->subMonth();

        // João - Mês anterior
        Transaction::create([
            'description' => 'Salário João',
            'amount' => 5000.00,
            'type' => 'income',
            'status' => 'approved',
            'date' => $previousMonth->copy()->day(5),
            'category_id' => $incomeCategory->id,
            'created_by' => $joao->id,
            'approved_by' => $joao->id,
            'approved_at' => now(),
            'auto_approved' => true,
        ]);

        Transaction::create([
            'description' => 'Supermercado João',
            'amount' => 420.00,
            'type' => 'expense',
            'status' => 'approved',
            'date' => $previousMonth->copy()->day(10),
            'category_id' => $expenseCategory->id,
            'created_by' => $joao->id,
            'approved_by' => $maria->id,
            'approved_at' => now(),
            'auto_approved' => false,
        ]);

        // Maria - Mês anterior
        Transaction::create([
            'description' => 'Salário Maria',
            'amount' => 4500.00,
            'type' => 'income',
            'status' => 'approved',
            'date' => $previousMonth->copy()->day(7),
            'category_id' => $incomeCategory->id,
            'created_by' => $maria->id,
            'approved_by' => $maria->id,
            'approved_at' => now(),
            'auto_approved' => true,
        ]);

        Transaction::create([
            'description' => 'Farmácia Maria',
            'amount' => 95.00,
            'type' => 'expense',
            'status' => 'approved',
            'date' => $previousMonth->copy()->day(12),
            'category_id' => $expenseCategory->id,
            'created_by' => $maria->id,
            'approved_by' => $joao->id,
            'approved_at' => now(),
            'auto_approved' => false,
        ]);
    }

    private function createHistoricalData($joao, $maria, $incomeCategory, $expenseCategory)
    {
        // Criar dados para os últimos 6 meses para mostrar tendências
        for ($i = 2; $i <= 6; $i++) {
            $month = Carbon::now()->subMonths($i);

            // João
            Transaction::create([
                'description' => 'Salário João',
                'amount' => 5000.00,
                'type' => 'income',
                'status' => 'approved',
                'date' => $month->copy()->day(5),
                'category_id' => $incomeCategory->id,
                'created_by' => $joao->id,
                'approved_by' => $joao->id,
                'approved_at' => now(),
                'auto_approved' => true,
            ]);

            Transaction::create([
                'description' => 'Supermercado João',
                'amount' => rand(300, 500), // Valor variado
                'type' => 'expense',
                'status' => 'approved',
                'date' => $month->copy()->day(10),
                'category_id' => $expenseCategory->id,
                'created_by' => $joao->id,
                'approved_by' => $maria->id,
                'approved_at' => now(),
                'auto_approved' => false,
            ]);

            // Maria
            Transaction::create([
                'description' => 'Salário Maria',
                'amount' => 4500.00,
                'type' => 'income',
                'status' => 'approved',
                'date' => $month->copy()->day(7),
                'category_id' => $incomeCategory->id,
                'created_by' => $maria->id,
                'approved_by' => $maria->id,
                'approved_at' => now(),
                'auto_approved' => true,
            ]);

            Transaction::create([
                'description' => 'Farmácia Maria',
                'amount' => rand(80, 120), // Valor variado
                'type' => 'expense',
                'status' => 'approved',
                'date' => $month->copy()->day(12),
                'category_id' => $expenseCategory->id,
                'created_by' => $maria->id,
                'approved_by' => $joao->id,
                'approved_at' => now(),
                'auto_approved' => false,
            ]);
        }
    }
}
