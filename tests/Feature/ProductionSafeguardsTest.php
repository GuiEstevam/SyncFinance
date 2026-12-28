<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\FinancialGoal;
use App\Models\Transaction;
use App\Models\User;
use Database\Seeders\DashboardTestDataSeeder;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\GoalSeeder;
use Database\Seeders\PartnerSetupSeeder;
use Database\Seeders\TransactionSeeder;
use Database\Seeders\UserAutoApproveSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class ProductionSafeguardsTest extends TestCase
{
    use RefreshDatabase;

    private string $originalEnvironment;

    protected function setUp(): void
    {
        parent::setUp();

        $this->originalEnvironment = $this->app['env'];
    }

    protected function tearDown(): void
    {
        $this->app['env'] = $this->originalEnvironment;

        parent::tearDown();
    }

    public static function blockedCommands(): array
    {
        return [
            'users:fix-passwords' => ['users:fix-passwords'],
            'test:sprint1' => ['test:sprint1'],
        ];
    }

    #[DataProvider('blockedCommands')]
    public function test_development_command_refuses_to_run_in_production(string $command): void
    {
        $user = User::factory()->create([
            'email' => 'test@example.com',
            'password' => Hash::make('senha-original'),
        ]);
        $hash = $user->password;
        $this->app['env'] = 'production';

        DB::enableQueryLog();

        $this->artisan($command)
            ->expectsOutputToContain('não pode ser executado em produção')
            ->assertFailed()
            ->run();

        $this->assertSame([], DB::getQueryLog());
        DB::disableQueryLog();
        $this->assertSame($hash, $user->fresh()->password);
    }

    public function test_partner_seeder_refuses_to_run_in_production(): void
    {
        $this->app['env'] = 'production';

        try {
            $this->artisan('db:seed', ['--class' => PartnerSetupSeeder::class, '--force' => true])->run();
            $this->fail('O seeder deveria ter recusado.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('não pode ser executado em produção', $e->getMessage());
        }

        $this->assertSame(0, User::count());
    }

    public function test_database_seeder_only_creates_categories_in_production(): void
    {
        $this->app['env'] = 'production';

        $this->artisan('db:seed', ['--class' => DatabaseSeeder::class, '--force' => true])
            ->assertSuccessful()
            ->run();

        $this->assertGreaterThan(0, Category::count());
        $this->assertSame(0, User::count());
        $this->assertSame(0, Transaction::count());
        $this->assertSame(0, FinancialGoal::count());
    }

    public static function fakeDataSeeders(): array
    {
        return [
            'DashboardTestDataSeeder' => [DashboardTestDataSeeder::class],
            'UserAutoApproveSeeder' => [UserAutoApproveSeeder::class],
            'TransactionSeeder' => [TransactionSeeder::class],
            'GoalSeeder' => [GoalSeeder::class],
        ];
    }

    #[DataProvider('fakeDataSeeders')]
    public function test_test_data_seeder_refuses_to_run_in_production(string $seeder): void
    {
        $this->createDataTheSeedersWouldTouch();
        $before = $this->databaseSnapshot();
        $this->app['env'] = 'production';

        DB::enableQueryLog();
        $exception = null;

        try {
            $this->artisan('db:seed', ['--class' => $seeder, '--force' => true])->run();
        } catch (RuntimeException $e) {
            $exception = $e;
        }

        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        $this->assertNotNull($exception, 'O seeder deveria ter recusado.');
        $this->assertStringContainsString(class_basename($seeder).' não pode ser executado em produção', $exception->getMessage());
        $this->assertSame([], $queries);
        $this->assertEquals($before, $this->databaseSnapshot());
    }

    #[DataProvider('fakeDataSeeders')]
    public function test_test_data_seeder_still_runs_outside_production(string $seeder): void
    {
        $this->createDataTheSeedersWouldTouch();
        $before = $this->databaseSnapshot();

        $this->artisan('db:seed', ['--class' => $seeder])
            ->assertSuccessful()
            ->run();

        $this->assertNotEquals($before, $this->databaseSnapshot());
    }

    private function createDataTheSeedersWouldTouch(): void
    {
        $joao = User::factory()->create(['name' => 'João Silva', 'auto_approve_limit' => false]);
        $maria = User::factory()->create(['name' => 'Maria Santos', 'auto_approve_limit' => false]);
        $income = Category::factory()->create(['type' => 'income', 'user_id' => null, 'is_active' => true]);
        $expense = Category::factory()->create(['type' => 'expense', 'user_id' => null, 'is_active' => true]);

        foreach ([[$joao, $income], [$maria, $expense]] as [$user, $category]) {
            Transaction::factory()->create([
                'type' => $category->type,
                'category_id' => $category->id,
                'created_by' => $user->id,
            ]);
        }

        FinancialGoal::create([
            'name' => 'Meta existente',
            'target_amount' => 1000,
            'current_amount' => 100,
            'target_date' => now()->addYear(),
            'user_id' => $joao->id,
        ]);
    }

    private function databaseSnapshot(): array
    {
        return collect(['users', 'categories', 'transactions', 'financial_goals'])
            ->mapWithKeys(fn (string $table) => [$table => DB::table($table)->orderBy('id')->get()->toArray()])
            ->all();
    }

    public function test_validation_without_custom_message_is_in_portuguese(): void
    {
        app()->setLocale('pt_BR');

        $errors = Validator::make(['amount' => null], ['amount' => 'required'])->errors();

        $this->assertSame('O campo valor é obrigatório.', $errors->first('amount'));
    }

    public function test_portuguese_translations_cover_every_framework_key(): void
    {
        foreach (['auth', 'pagination', 'passwords', 'validation'] as $group) {
            $english = require base_path("vendor/laravel/framework/src/Illuminate/Translation/lang/en/{$group}.php");
            $portuguese = require lang_path("pt_BR/{$group}.php");
            unset($english['custom'], $english['attributes']);

            $missing = array_diff(array_keys(Arr::dot($english)), array_keys(Arr::dot($portuguese)));

            $this->assertSame([], array_values($missing), "Chaves sem tradução em {$group}");
        }
    }
}
