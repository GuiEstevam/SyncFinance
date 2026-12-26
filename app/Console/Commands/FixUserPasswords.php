<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class FixUserPasswords extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'users:fix-passwords {--password=password : Senha padrão para todos os usuários}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Corrige as senhas dos usuários de teste (remove hash duplo)';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        if ($this->laravel->isProduction()) {
            $this->error('users:fix-passwords não pode ser executado em produção: ele redefine senhas de usuários de teste.');

            return Command::FAILURE;
        }

        $password = $this->option('password');

        $this->info('🔧 Corrigindo senhas dos usuários de teste...');
        $this->newLine();

        // Usuários de teste conhecidos
        $testUsers = [
            'usuario1@teste.com',
            'usuario2@teste.com',
            'test@example.com',
        ];

        $fixed = 0;
        $notFound = 0;

        foreach ($testUsers as $email) {
            $user = User::where('email', $email)->first();

            if ($user) {
                // Atualizar senha usando bcrypt
                $user->password = bcrypt($password);
                $user->save();

                $this->info("✅ Senha corrigida para: {$user->name} ({$email})");
                $fixed++;
            } else {
                $this->warn("⚠️  Usuário não encontrado: {$email}");
                $notFound++;
            }
        }

        $this->newLine();
        $this->info('📊 Resumo:');
        $this->info("   ✅ Corrigidos: {$fixed}");
        $this->info("   ⚠️  Não encontrados: {$notFound}");
        $this->newLine();
        $this->info('💡 Agora você pode fazer login com:');
        $this->info("   👤 usuario1@teste.com / {$password}");
        $this->info("   👤 usuario2@teste.com / {$password}");
        $this->info("   👤 test@example.com / {$password}");

        return Command::SUCCESS;
    }
}
