<?php

namespace Tests\Unit;

use App\Models\FinancialGoal;
use App\Models\User;
use App\Services\GoalService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class GoalServiceTest extends TestCase
{
    use RefreshDatabase;

    protected GoalService $goalService;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->goalService = new GoalService;
        $this->user = User::factory()->create();
    }

    public function test_calculate_progress(): void
    {
        $goal = FinancialGoal::create([
            'name' => 'Meta teste',
            'description' => null,
            'target_amount' => 1000,
            'current_amount' => 250,
            'target_date' => now()->addMonths(6),
            'status' => 'active',
            'priority' => 'medium',
            'color' => '#10B981',
            'icon' => 'target',
            'user_id' => $this->user->id,
            'contributions' => [],
        ]);

        $progress = $this->goalService->calculateProgress($goal);

        $this->assertSame(25.0, $progress['percentage']);
        $this->assertSame(750.0, (float) $progress['remaining']);
        $this->assertFalse($progress['achieved']);
        $this->assertSame(250.0, (float) $progress['current_amount']);
        $this->assertSame(1000.0, (float) $progress['target_amount']);
    }

    public function test_calculate_progress_achieved(): void
    {
        $goal = FinancialGoal::create([
            'name' => 'Meta atingida',
            'description' => null,
            'target_amount' => 100,
            'current_amount' => 100,
            'target_date' => now()->addMonths(1),
            'status' => 'active',
            'priority' => 'medium',
            'color' => '#10B981',
            'icon' => 'target',
            'user_id' => $this->user->id,
            'contributions' => [],
        ]);

        $progress = $this->goalService->calculateProgress($goal);

        $this->assertTrue($progress['achieved']);
        $this->assertSame(100.0, $progress['percentage']);
    }

    public function test_add_contribution(): void
    {
        $goal = FinancialGoal::create([
            'name' => 'Meta',
            'description' => null,
            'target_amount' => 500,
            'current_amount' => 0,
            'target_date' => now()->addMonths(3),
            'status' => 'active',
            'priority' => 'medium',
            'color' => '#10B981',
            'icon' => 'target',
            'user_id' => $this->user->id,
            'contributions' => [],
        ]);

        $this->actingAs($this->user);

        $success = $this->goalService->addContribution($goal, 100, 'Primeira', $this->user->id);

        $this->assertTrue($success);
        $goal->refresh();
        $this->assertSame(100.0, (float) $goal->current_amount);
        $this->assertCount(1, $goal->contributions ?? []);
    }

    public function test_update_goal_status_marks_completed_when_achieved(): void
    {
        $goal = FinancialGoal::create([
            'name' => 'Meta atingida',
            'description' => null,
            'target_amount' => 100,
            'current_amount' => 100,
            'target_date' => now()->addMonths(1),
            'status' => 'active',
            'priority' => 'medium',
            'color' => '#10B981',
            'icon' => 'target',
            'user_id' => $this->user->id,
            'contributions' => [],
        ]);

        $result = $this->goalService->updateGoalStatus($goal);

        $this->assertTrue($result);
        $goal->refresh();
        $this->assertSame('completed', $goal->status);
    }

    public function test_get_statistics(): void
    {
        FinancialGoal::create([
            'name' => 'Ativa 1',
            'description' => null,
            'target_amount' => 1000,
            'current_amount' => 100,
            'target_date' => now()->addMonths(6),
            'status' => 'active',
            'priority' => 'medium',
            'color' => '#10B981',
            'icon' => 'target',
            'user_id' => $this->user->id,
            'contributions' => [],
        ]);
        FinancialGoal::create([
            'name' => 'Concluída',
            'description' => null,
            'target_amount' => 500,
            'current_amount' => 500,
            'target_date' => now()->addMonths(1),
            'status' => 'completed',
            'priority' => 'medium',
            'color' => '#10B981',
            'icon' => 'target',
            'user_id' => $this->user->id,
            'contributions' => [],
        ]);

        $stats = $this->goalService->getGoalStatistics($this->user);

        $this->assertSame(2, $stats['total']);
        $this->assertSame(1, $stats['active']);
        $this->assertSame(1, $stats['completed']);
        $this->assertSame(1000.0, (float) $stats['total_target']);
        $this->assertSame(100.0, (float) $stats['total_current']);
    }

    public function test_add_contribution_from_stale_copy_keeps_both_values(): void
    {
        $goal = $this->createActiveGoal();
        $stale = FinancialGoal::find($goal->id);

        $this->goalService->addContribution($goal, 100, 'Primeira', $this->user->id);
        $this->goalService->addContribution($stale, 50, 'Segunda', $this->user->id);

        $goal->refresh();
        $this->assertSame(150.0, (float) $goal->current_amount);
        $this->assertCount(2, $goal->contributions);
        $this->assertSame(150.0, (float) $stale->current_amount);
    }

    public function test_add_contribution_refuses_goal_that_is_no_longer_active(): void
    {
        $goal = $this->createActiveGoal();
        FinancialGoal::find($goal->id)->cancel();

        try {
            $this->goalService->addContribution($goal, 100, null, $this->user->id);
            $this->fail('A contribuição deveria ter sido recusada.');
        } catch (ValidationException $e) {
            $this->assertSame(
                'Esta meta não está mais ativa e não aceita contribuições.',
                $e->errors()['http_error'][0]
            );
        }

        $goal->refresh();
        $this->assertSame(0.0, (float) $goal->current_amount);
        $this->assertEmpty($goal->contributions);
    }

    private function createActiveGoal(): FinancialGoal
    {
        return FinancialGoal::create([
            'name' => 'Meta',
            'target_amount' => 500,
            'current_amount' => 0,
            'target_date' => now()->addMonths(3),
            'status' => 'active',
            'priority' => 'medium',
            'color' => '#10B981',
            'icon' => 'target',
            'user_id' => $this->user->id,
            'contributions' => [],
        ]);
    }
}
