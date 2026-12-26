<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\FinancialGoal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GoalAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    protected User $owner;
    protected User $otherUser;
    protected FinancialGoal $goal;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = User::factory()->create();
        $this->otherUser = User::factory()->create();
        $this->goal = FinancialGoal::create([
            'name' => 'Meta do dono',
            'description' => null,
            'target_amount' => 1000,
            'current_amount' => 0,
            'target_date' => now()->addMonths(6),
            'status' => 'active',
            'priority' => 'medium',
            'color' => '#10B981',
            'icon' => 'target',
            'user_id' => $this->owner->id,
            'contributions' => [],
        ]);
    }

    public function test_owner_can_view_goal(): void
    {
        $response = $this->actingAs($this->owner)
            ->get(route('goals.show', $this->goal));

        $response->assertRedirect(route('goals.index'));
    }

    public function test_other_user_cannot_view_goal(): void
    {
        $response = $this->actingAs($this->otherUser)
            ->get(route('goals.show', $this->goal));

        $response->assertForbidden();
    }

    public function test_owner_can_access_edit_goal(): void
    {
        $response = $this->actingAs($this->owner)
            ->get(route('goals.edit', $this->goal));

        $response->assertRedirect(route('goals.index'));
    }

    public function test_other_user_cannot_edit_goal(): void
    {
        $response = $this->actingAs($this->otherUser)
            ->put(route('goals.update', $this->goal), [
                'name' => 'Alterado',
                'target_amount' => 999,
                'target_date' => $this->goal->target_date->format('Y-m-d'),
                'priority' => 'high',
                'color' => $this->goal->color,
                'icon' => $this->goal->icon,
            ]);

        $response->assertForbidden();
    }

    public function test_other_user_cannot_delete_goal(): void
    {
        $response = $this->actingAs($this->otherUser)
            ->delete(route('goals.destroy', $this->goal));

        $response->assertForbidden();
    }

    public function test_other_user_cannot_mark_goal_completed(): void
    {
        $response = $this->actingAs($this->otherUser)
            ->patch(route('goals.mark-completed', $this->goal));

        $response->assertForbidden();
    }

    public function test_other_user_cannot_add_contribution(): void
    {
        $response = $this->actingAs($this->otherUser)
            ->post(route('goals.add-contribution', $this->goal), [
                'amount' => 50,
                'description' => 'Contribuição',
            ]);

        $response->assertForbidden();
    }
}
