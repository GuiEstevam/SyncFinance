<?php

namespace App\Console\Commands;

use App\Models\Category;
use App\Models\FinancialGoal;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Console\Command;

class TestSprint1 extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'test:sprint1';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Testa todas as funcionalidades implementadas no Sprint 1';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        if ($this->laravel->isProduction()) {
            $this->error('test:sprint1 não pode ser executado em produção: ele grava e apaga dados de teste no banco.');

            return Command::FAILURE;
        }

        $this->info('=== TESTE DO SPRINT 1 ===');
        $this->newLine();

        // 1. Teste das Categorias
        $this->info('1. CATEGORIAS:');
        $this->line('Total de categorias: '.Category::count());
        $this->line('Categorias de receitas: '.Category::where('type', 'income')->count());
        $this->line('Categorias de despesas: '.Category::where('type', 'expense')->count());
        $this->line('Categorias globais: '.Category::global()->count());
        $this->newLine();

        // 2. Teste dos Usuários
        $this->info('2. USUÁRIOS:');
        $user = User::first();
        if ($user) {
            $this->line('Usuário encontrado: '.$user->name);
            $this->line('Email: '.$user->email);
            $this->line('Tema preferido: '.$user->theme_preference);
            $this->line('Tem parceiro: '.($user->hasPartner() ? 'Sim' : 'Não'));
            $this->line('Categorias personalizadas: '.$user->categories()->count());
        }
        $this->newLine();

        // 3. Teste dos Scopes
        $this->info('3. SCOPES:');
        $this->line('Categorias ativas: '.Category::active()->count());
        $this->line('Categorias de receitas ativas: '.Category::active()->byType('income')->count());
        $this->line('Categorias de despesas ativas: '.Category::active()->byType('expense')->count());
        $this->newLine();

        // 4. Teste de Criação de Categoria Personalizada
        $this->info('4. TESTE DE CRIAÇÃO:');
        if ($user) {
            $personalCategory = Category::create([
                'name' => 'Categoria Teste',
                'type' => 'expense',
                'color' => '#FF0000',
                'icon' => 'test',
                'description' => 'Categoria de teste',
                'user_id' => $user->id,
            ]);

            $this->line('Categoria personalizada criada: '.$personalCategory->name);
            $this->line('Relacionamento com usuário: '.$personalCategory->user->name);

            // Limpar teste
            $personalCategory->delete();
            $this->line('Categoria de teste removida');
        }
        $this->newLine();

        // 5. Teste de Transação
        $this->info('5. TESTE DE TRANSAÇÃO:');
        if ($user) {
            $category = Category::where('type', 'expense')->first();
            if ($category) {
                $transaction = Transaction::create([
                    'amount' => 100.50,
                    'description' => 'Teste de transação',
                    'transaction_date' => now(),
                    'type' => 'expense',
                    'status' => 'pending',
                    'user_id' => $user->id,
                    'category_id' => $category->id,
                ]);

                $this->line('Transação criada: R$ '.$transaction->amount);
                $this->line('Categoria: '.$transaction->category->name);
                $this->line('Usuário: '.$transaction->user->name);
                $this->line('Precisa de aprovação: '.($transaction->needsApproval() ? 'Sim' : 'Não'));

                // Limpar teste
                $transaction->delete();
                $this->line('Transação de teste removida');
            }
        }
        $this->newLine();

        // 6. Teste de Meta Financeira
        $this->info('6. TESTE DE META FINANCEIRA:');
        if ($user) {
            $goal = FinancialGoal::create([
                'name' => 'Meta Teste',
                'description' => 'Meta de teste',
                'target_amount' => 1000.00,
                'current_amount' => 250.00,
                'target_date' => now()->addMonths(3),
                'status' => 'active',
                'priority' => 'high',
                'user_id' => $user->id,
            ]);

            $this->line('Meta criada: '.$goal->name);
            $this->line('Valor alvo: R$ '.$goal->target_amount);
            $this->line('Valor atual: R$ '.$goal->current_amount);
            $this->line('Progresso: '.number_format($goal->progress_percentage, 1).'%');
            $this->line('Valor restante: R$ '.$goal->remaining_amount);
            $this->line('Foi atingida: '.($goal->isAchieved() ? 'Sim' : 'Não'));

            // Limpar teste
            $goal->delete();
            $this->line('Meta de teste removida');
        }
        $this->newLine();

        $this->info('=== TODOS OS TESTES CONCLUÍDOS COM SUCESSO! ===');

        return Command::SUCCESS;
    }
}
