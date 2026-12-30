<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Category;
use App\Models\FinancialGoal;
use App\Models\Notification;
use App\Models\Transaction;
use App\Models\TransactionComment;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Laravel\Jetstream\Features;
use RuntimeException;
use Tests\TestCase;

class DeleteAccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_accounts_can_be_deleted(): void
    {
        if (! Features::hasAccountDeletionFeatures()) {
            $this->markTestSkipped('Account deletion is not enabled.');
        }

        $this->actingAs($user = User::factory()->create());

        $this->delete('/user', [
            'password' => 'password',
        ]);

        $this->assertNull($user->fresh());
    }

    public function test_correct_password_must_be_provided_before_account_can_be_deleted(): void
    {
        if (! Features::hasAccountDeletionFeatures()) {
            $this->markTestSkipped('Account deletion is not enabled.');
        }

        $this->actingAs($user = User::factory()->create());

        $this->delete('/user', [
            'password' => 'wrong-password',
        ]);

        $this->assertNotNull($user->fresh());
    }

    public function test_deleting_an_account_removes_its_data_and_keeps_the_partner_data(): void
    {
        $this->assertForeignKeysAreEnforced();
        Storage::fake('public');
        config(['session.driver' => 'database']);

        [$user, $partner, $data] = $this->coupleWithData();

        $this->actingAs($user)
            ->delete('/user', ['password' => 'password'])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/');

        $this->assertModelMissing($user);
        $this->assertModelMissing($data['category']);
        $this->assertModelMissing($data['transaction']);
        $this->assertModelMissing($data['goal']);
        $this->assertDatabaseMissing('transaction_comments', ['transaction_id' => $data['transaction']->id]);
        $this->assertDatabaseMissing('transaction_comments', ['user_id' => $user->id]);
        $this->assertDatabaseMissing('notifications', ['user_id' => $user->id]);
        $this->assertDatabaseMissing('audit_logs', ['user_id' => $user->id]);
        $this->assertDatabaseMissing('personal_access_tokens', ['tokenable_id' => $user->id]);
        $this->assertDatabaseMissing('sessions', ['id' => 'sessao-teste']);
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);
        Storage::disk('public')->assertMissing($user->profile_photo_path);

        $this->assertNull($partner->fresh()->partner_id);
        $this->assertModelExists($data['partnerTransaction']);
        $this->assertNull($data['partnerTransaction']->fresh()->approved_by);
        $this->assertSame('approved', $data['partnerTransaction']->fresh()->status);
        $this->assertModelExists($data['partnerCategory']);
        $this->assertModelExists($data['partnerGoal']);
        $this->assertModelExists($data['partnerComment']);
        $this->assertModelExists($data['partnerNotification']);
        $this->assertSame(1, $partner->tokens()->count());
    }

    public function test_category_used_by_the_partner_is_handed_over_instead_of_deleted(): void
    {
        $this->assertForeignKeysAreEnforced();
        Log::spy();

        [$user, $partner, $data] = $this->coupleWithData();
        $shared = Category::factory()->expense()->create(['user_id' => $user->id, 'name' => 'Mercado do casal']);
        $transaction = Transaction::factory()->expense()->pending()->create([
            'created_by' => $partner->id,
            'category_id' => $shared->id,
        ]);

        $this->actingAs($user)
            ->delete('/user', ['password' => 'password'])
            ->assertRedirect('/');

        $this->assertModelMissing($user);
        $this->assertModelMissing($data['category']);
        $this->assertSame($shared->id, $transaction->fresh()->category_id);
        $this->assertSame($partner->id, $shared->fresh()->user_id);
        $this->assertSame('Mercado do casal', $shared->fresh()->name);
        Log::shouldHaveReceived('info')->once()->withArgs(
            fn (string $message, array $context) => $context['category_ids'] === [$shared->id]
                && $context['new_owner_id'] === $partner->id
        );
    }

    public function test_category_used_by_a_former_partner_is_handed_over_to_them(): void
    {
        $user = User::factory()->create();
        $former = User::factory()->create();
        $category = Category::factory()->expense()->create(['user_id' => $user->id]);
        $transaction = Transaction::factory()->expense()->pending()->create([
            'created_by' => $former->id,
            'category_id' => $category->id,
        ]);

        $this->actingAs($user)->delete('/user', ['password' => 'password'])->assertRedirect('/');

        $this->assertModelMissing($user);
        $this->assertModelExists($transaction);
        $this->assertSame($former->id, $category->fresh()->user_id);
    }

    public function test_deleting_an_account_removes_the_notifications_it_caused(): void
    {
        [$user, $partner, $data] = $this->coupleWithData();
        $service = app(NotificationService::class);
        $former = User::factory()->create();
        $old = fn (User $to, string $message, array $extra = []) => Notification::create([
            'user_id' => $to->id, 'type' => 'transaction_created', 'title' => 't', 'message' => $message, 'data' => $extra,
        ]);

        $removed = [
            $service->notifyPartner($user, 'comment_created', 'Novo comentário', 'com autor'),
            // Gravados antes de o autor ser guardado
            $old($partner, 'transação', ['transaction_id' => $data['transaction']->id]),
            $old($former, 'meta', ['goal_id' => $data['goal']->id]),
            $old($partner, "{$user->name} aprovou a transação: X", ['transaction_id' => $data['partnerTransaction']->id]),
        ];
        $kept = [
            $data['partnerNotification'],
            $old($partner, "{$user->name} citado, mas de outro autor", ['actor_id' => $former->id]),
            $old($partner, 'Outra pessoa', ['transaction_id' => $data['partnerTransaction']->id]),
            $old($former, "{$user->name} pode ser outra pessoa com o mesmo nome"),
        ];
        $this->assertSame(6, $service->getUnreadCount($partner));

        $this->actingAs($user)->delete('/user', ['password' => 'password'])->assertRedirect('/');

        foreach ($removed as $notification) {
            $this->assertModelMissing($notification);
        }
        foreach ($kept as $notification) {
            $this->assertModelExists($notification);
        }
        $this->assertSame(3, $service->getUnreadCount($partner));
    }

    public function test_failure_during_account_deletion_undoes_everything(): void
    {
        $this->assertForeignKeysAreEnforced();
        Storage::fake('public');

        [$user, $partner, $data] = $this->coupleWithData();
        $shared = Category::factory()->expense()->create(['user_id' => $user->id]);
        Transaction::factory()->expense()->pending()->create([
            'created_by' => $partner->id,
            'category_id' => $shared->id,
        ]);

        // Falha no último passo, quando o restante já foi apagado
        User::deleting(fn () => throw new RuntimeException('falha simulada'));

        $this->actingAs($user)
            ->delete('/user', ['password' => 'password'])
            ->assertServerError();

        $this->assertModelExists($user);
        $this->assertModelExists($data['category']);
        $this->assertModelExists($data['transaction']);
        $this->assertModelExists($data['goal']);
        $this->assertModelExists($data['partnerComment']);
        $this->assertSame($user->id, $shared->fresh()->user_id);
        $this->assertSame($partner->id, $user->fresh()->partner_id);
        $this->assertSame($user->id, $partner->fresh()->partner_id);
        $this->assertSame($user->id, $data['partnerTransaction']->fresh()->approved_by);
        $this->assertSame(1, $user->tokens()->count());
        $this->assertDatabaseHas('sessions', ['user_id' => $user->id]);
        Storage::disk('public')->assertExists($user->profile_photo_path);
    }

    private function assertForeignKeysAreEnforced(): void
    {
        $this->assertSame(1, (int) DB::selectOne('PRAGMA foreign_keys')->foreign_keys);
    }

    /**
     * Casal vinculado com dados dos dois lados.
     *
     * @return array{User, User, array<string, \Illuminate\Database\Eloquent\Model>}
     */
    private function coupleWithData(): array
    {
        $user = User::factory()->create();
        $partner = User::factory()->create(['partner_id' => $user->id]);

        $photo = UploadedFile::fake()->create('foto.jpg', 1)->store('profile-photos', 'public');
        $user->forceFill(['partner_id' => $partner->id, 'profile_photo_path' => $photo])->save();

        $category = Category::factory()->expense()->create(['user_id' => $user->id]);
        $partnerCategory = Category::factory()->expense()->create(['user_id' => $partner->id]);

        $transaction = Transaction::factory()->expense()->pending()->create([
            'created_by' => $user->id,
            'category_id' => $category->id,
        ]);
        $partnerTransaction = Transaction::factory()->expense()->create([
            'created_by' => $partner->id,
            'category_id' => $partnerCategory->id,
            'status' => 'approved',
            'approved_by' => $user->id,
            'approved_at' => now(),
        ]);

        TransactionComment::create(['transaction_id' => $transaction->id, 'user_id' => $user->id, 'comment' => 'meu']);
        TransactionComment::create(['transaction_id' => $transaction->id, 'user_id' => $partner->id, 'comment' => 'na sua']);
        TransactionComment::create(['transaction_id' => $partnerTransaction->id, 'user_id' => $user->id, 'comment' => 'na dele']);
        $partnerComment = TransactionComment::create(['transaction_id' => $partnerTransaction->id, 'user_id' => $partner->id, 'comment' => 'dele']);

        $goal = FinancialGoal::create(['user_id' => $user->id, 'name' => 'Viagem', 'target_amount' => 100, 'contributions' => [['amount' => 10]]]);
        $partnerGoal = FinancialGoal::create(['user_id' => $partner->id, 'name' => 'Carro', 'target_amount' => 100]);

        Notification::create(['user_id' => $user->id, 'type' => 'goal_achieved', 'title' => 'a', 'message' => 'a']);
        $partnerNotification = Notification::create(['user_id' => $partner->id, 'type' => 'goal_achieved', 'title' => 'b', 'message' => 'b']);

        AuditLog::create(['user_id' => $user->id, 'action' => 'create', 'model_type' => Transaction::class, 'model_id' => $transaction->id]);

        $user->createToken('app');
        $partner->createToken('app');
        DB::table('sessions')->insert(['id' => 'sessao-teste', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);
        DB::table('password_reset_tokens')->insert(['email' => $user->email, 'token' => 'x', 'created_at' => now()]);

        return [$user, $partner, compact(
            'category', 'partnerCategory', 'transaction', 'partnerTransaction',
            'partnerComment', 'goal', 'partnerGoal', 'partnerNotification',
        )];
    }
}
