<?php

namespace Tests\Feature;

use App\Events\CommentCreated;
use App\Events\GoalUpcoming;
use App\Events\TransactionApproved;
use App\Events\TransactionCreated;
use App\Models\Category;
use App\Models\FinancialGoal;
use App\Models\Notification;
use App\Models\Transaction;
use App\Models\TransactionComment;
use App\Models\User;
use App\Services\GoalService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class NotificationEventsTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected User $partner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create(['name' => 'User A']);
        $this->partner = User::factory()->create(['name' => 'User B', 'partner_id' => $this->user->id]);
        $this->user->update(['partner_id' => $this->partner->id]);
    }

    public function test_transaction_created_notifies_partner(): void
    {
        $category = Category::factory()->create(['user_id' => $this->user->id]);
        $transaction = Transaction::factory()->create([
            'created_by' => $this->user->id,
            'category_id' => $category->id,
        ]);

        event(new TransactionCreated($transaction, $this->user));

        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->partner->id,
            'type' => 'transaction_created',
            'title' => 'Nova transação',
        ]);
        $this->assertSame(
            1,
            Notification::where('user_id', $this->partner->id)->where('type', 'transaction_created')->count(),
            'Cada evento deve gerar exatamente uma notificação'
        );
    }

    public function test_transaction_approved_notifies_partner(): void
    {
        $category = Category::factory()->create(['user_id' => $this->partner->id]);
        $transaction = Transaction::factory()->create([
            'created_by' => $this->user->id,
            'category_id' => $category->id,
            'status' => 'pending',
        ]);

        event(new TransactionApproved($transaction, $this->partner));

        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->user->id,
            'type' => 'transaction_approved',
            'title' => 'Transação aprovada',
        ]);
        $this->assertSame(
            1,
            Notification::where('user_id', $this->user->id)->where('type', 'transaction_approved')->count(),
            'Cada evento deve gerar exatamente uma notificação'
        );
    }

    public function test_comment_created_notifies_partner(): void
    {
        $category = Category::factory()->create(['user_id' => $this->user->id]);
        $transaction = Transaction::factory()->create([
            'created_by' => $this->user->id,
            'category_id' => $category->id,
        ]);
        $comment = TransactionComment::create([
            'transaction_id' => $transaction->id,
            'user_id' => $this->user->id,
            'comment' => 'Comentário',
        ]);

        event(new CommentCreated($comment, $transaction, $this->user));

        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->partner->id,
            'type' => 'comment_created',
        ]);
        $this->assertSame(
            1,
            Notification::where('user_id', $this->partner->id)->where('type', 'comment_created')->count(),
            'Cada evento deve gerar exatamente uma notificação'
        );
    }

    public function test_goal_upcoming_notifies_partner(): void
    {
        $goal = FinancialGoal::create([
            'name' => 'Meta próxima',
            'description' => null,
            'target_amount' => 1000,
            'current_amount' => 500,
            'target_date' => now()->addDays(15),
            'status' => 'active',
            'priority' => 'medium',
            'color' => '#10B981',
            'icon' => 'target',
            'user_id' => $this->user->id,
            'contributions' => [],
        ]);

        event(new GoalUpcoming($goal, $this->user));

        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->partner->id,
            'type' => 'goal_upcoming',
        ]);
    }

    public function test_goal_upcoming_has_no_link_and_is_sent_once_per_goal_per_day(): void
    {
        $goal = $this->createGoalNearDeadline();
        $other = $this->createGoalNearDeadline();

        $this->contribute($goal, 10);
        $this->contribute($goal, 10);
        $this->contribute($other, 10);

        $notifications = Notification::where('user_id', $this->partner->id)->where('type', 'goal_upcoming')->get();
        $this->assertCount(2, $notifications);
        $this->assertEqualsCanonicalizing(
            [$goal->id, $other->id],
            $notifications->pluck('data.goal_id')->all()
        );
        $notifications->each(fn ($n) => $this->assertArrayNotHasKey('link', $n->data));

        $this->travel(1)->days();
        $this->contribute($goal, 10);

        $this->assertSame(3, Notification::where('type', 'goal_upcoming')->count());
    }

    public function test_contribution_that_reaches_goal_sends_only_goal_achieved(): void
    {
        $goal = $this->createGoalNearDeadline();
        $stale = FinancialGoal::find($goal->id);

        $this->contribute($goal, 500);

        $this->assertSame('completed', $goal->fresh()->status);
        $this->assertSame(0, Notification::where('type', 'goal_upcoming')->count());
        $notification = Notification::where('type', 'goal_achieved')->sole();
        $this->assertSame($this->partner->id, $notification->user_id);
        $this->assertSame(['actor_id' => $this->user->id, 'goal_id' => $goal->id], $notification->data);

        // Segunda requisição simultânea, ainda com a meta "ativa" na memória
        $this->actingAs($this->user);
        try {
            app(GoalService::class)->addContribution($stale, 10, null, $this->user->id);
            $this->fail('A contribuição deveria ter sido recusada.');
        } catch (ValidationException) {
            $this->assertSame(1, Notification::where('type', 'goal_achieved')->count());
        }
    }

    private function createGoalNearDeadline(): FinancialGoal
    {
        return FinancialGoal::create([
            'name' => 'Meta próxima',
            'target_amount' => 1000,
            'current_amount' => 500,
            'target_date' => now()->addDays(15),
            'status' => 'active',
            'priority' => 'medium',
            'color' => '#10B981',
            'icon' => 'target',
            'user_id' => $this->user->id,
            'contributions' => [],
        ]);
    }

    private function contribute(FinancialGoal $goal, float $amount): void
    {
        $this->actingAs($this->user)
            ->post(route('goals.add-contribution', $goal), ['amount' => $amount])
            ->assertSessionHasNoErrors()
            ->assertRedirect();
    }

    public function test_no_notification_when_user_has_no_partner(): void
    {
        $userWithoutPartner = User::factory()->create();
        $category = Category::factory()->create(['user_id' => $userWithoutPartner->id]);
        $transaction = Transaction::factory()->create([
            'created_by' => $userWithoutPartner->id,
            'category_id' => $category->id,
        ]);

        event(new TransactionCreated($transaction, $userWithoutPartner));

        $count = Notification::where('type', 'transaction_created')->count();
        $this->assertSame(0, $count);
    }
}
