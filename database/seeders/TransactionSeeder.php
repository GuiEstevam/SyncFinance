<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use RuntimeException;

class TransactionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('TransactionSeeder não pode ser executado em produção: ele grava transações fictícias.');
        }

        // Buscar o primeiro usuário ou criar um se não existir
        $user = User::first();

        if (! $user) {
            $this->command->warn('Nenhum usuário encontrado. Por favor, execute o UserSeeder primeiro ou crie um usuário manualmente.');

            return;
        }

        // Buscar categorias ativas
        $incomeCategories = Category::where('type', 'income')
            ->where('is_active', true)
            ->whereNull('user_id')
            ->get();

        $expenseCategories = Category::where('type', 'expense')
            ->where('is_active', true)
            ->whereNull('user_id')
            ->get();

        if ($incomeCategories->isEmpty() || $expenseCategories->isEmpty()) {
            $this->command->warn('Categorias não encontradas. Por favor, execute o CategorySeeder primeiro.');

            return;
        }

        $this->command->info('Criando transações de teste...');

        // Criar transações variadas nos últimos 6 meses
        $descriptions = [
            'income' => [
                'Salário mensal',
                'Freelance projeto cliente',
                'Renda de investimentos',
                'Venda de produto',
                'Pagamento de consultoria',
                'Recebimento de aluguel',
                'Prêmio recebido',
                'Reembolso',
                'Transferência recebida',
                'Bonus anual',
            ],
            'expense' => [
                'Supermercado',
                'Restaurante',
                'Combustível',
                'Uber/Taxi',
                'Aluguel',
                'Condomínio',
                'Conta de luz',
                'Conta de água',
                'Internet',
                'Plano de celular',
                'Farmácia',
                'Academia',
                'Streaming',
                'Roupas',
                'Livros',
                'Cursos online',
                'Cinema',
                'Viagem',
                'Presente',
                'Manutenção carro',
            ],
        ];

        $notes = [
            'Pagamento efetuado',
            'Aguardando confirmação',
            'Transferência automática',
            'Pagamento recorrente',
            'Compra pontual',
            null,
            'Reembolso pendente',
            'Pagamento adiantado',
            'Negociação de desconto',
            null,
        ];

        $transactions = [];

        // Criar 150 transações (mais que suficiente para testar paginação com 20 por página)
        for ($i = 0; $i < 150; $i++) {
            // Alternar entre receita e despesa
            $type = $i % 3 === 0 ? 'income' : 'expense';

            // Selecionar categoria apropriada
            $categories = $type === 'income' ? $incomeCategories : $expenseCategories;
            $category = $categories->random();

            // Gerar data aleatória nos últimos 6 meses
            $daysAgo = rand(0, 180);
            $date = Carbon::now()->subDays($daysAgo);

            // Definir status (70% aprovadas, 20% pendentes, 10% rejeitadas)
            $statusRand = rand(1, 100);
            if ($statusRand <= 70) {
                $status = 'approved';
                $approvedBy = $user->id;
                $approvedAt = $date->copy()->addDays(rand(0, 3));
                $autoApproved = rand(1, 100) <= 50; // 50% auto-aprovadas
            } elseif ($statusRand <= 90) {
                $status = 'pending';
                $approvedBy = null;
                $approvedAt = null;
                $autoApproved = false;
            } else {
                $status = 'rejected';
                $approvedBy = $user->id;
                $approvedAt = $date->copy()->addDays(rand(0, 5));
                $autoApproved = false;
            }

            // Gerar valores realistas
            if ($type === 'income') {
                $amount = rand(500, 50000) / 100; // Entre R$ 5,00 e R$ 500,00
            } else {
                $amount = rand(100, 20000) / 100; // Entre R$ 1,00 e R$ 200,00
            }

            // Selecionar descrição e notas
            $description = $descriptions[$type][array_rand($descriptions[$type])];
            $note = rand(1, 100) <= 60 ? $notes[array_rand($notes)] : null; // 60% têm notas

            $transactions[] = [
                'description' => $description.' #'.($i + 1),
                'amount' => $amount,
                'type' => $type,
                'category_id' => $category->id,
                'date' => $date->format('Y-m-d'),
                'notes' => $note,
                'created_by' => $user->id,
                'status' => $status,
                'approved_by' => $approvedBy,
                'approved_at' => $approvedAt ? $approvedAt->format('Y-m-d H:i:s') : null,
                'auto_approved' => $autoApproved,
                'created_at' => $date->copy()->subHours(rand(0, 23)),
                'updated_at' => $date->copy()->subHours(rand(0, 23)),
            ];

            // Inserir em lotes de 50 para melhor performance
            if (count($transactions) >= 50) {
                Transaction::insert($transactions);
                $transactions = [];
                $this->command->info('Inseridas 50 transações...');
            }
        }

        // Inserir as transações restantes
        if (! empty($transactions)) {
            Transaction::insert($transactions);
        }

        $this->command->info('✅ Transações de teste criadas com sucesso!');
        $this->command->info('Total: 150 transações criadas');
        $this->command->info('Status: ~70% aprovadas, ~20% pendentes, ~10% rejeitadas');
    }
}
