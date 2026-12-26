<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\FinancialGoal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GoalControllerTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected User $otherUser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->otherUser = User::factory()->create();
    }

    public function test_can_create_goal(): void
    {
        $data = [
            'name' => 'Meta de viagem',
            'description' => 'Guardar para viagem',
            'target_amount' => 5000,
            'target_date' => now()->addMonths(6)->format('Y-m-d'),
            'priority' => 'high',
            'color' => '#10B981',
            'icon' => 'target',
        ];

        $response = $this->actingAs($this->user)
            ->post(route('goals.store'), $data);

        $response->assertRedirect(route('goals.index'));
        $this->assertDatabaseHas('financial_goals', [
            'name' => 'Meta de viagem',
            'user_id' => $this->user->id,
            'target_amount' => 5000,
            'status' => 'active',
        ]);
    }

    public function test_can_update_goal(): void
    {
        $goal = FinancialGoal::create([
            'name' => 'Meta antiga',
            'description' => null,
            'target_amount' => 1000,
            'current_amount' => 0,
            'target_date' => now()->addYear(),
            'status' => 'active',
            'priority' => 'medium',
            'color' => '#10B981',
            'icon' => 'target',
            'user_id' => $this->user->id,
            'contributions' => [],
        ]);

        $response = $this->actingAs($this->user)
            ->put(route('goals.update', $goal), [
                'name' => 'Meta atualizada',
                'description' => 'Desc atualizada',
                'target_amount' => 2000,
                'target_date' => $goal->target_date->format('Y-m-d'),
                'priority' => 'high',
                'color' => $goal->color,
                'icon' => $goal->icon,
            ]);

        $response->assertRedirect(route('goals.index'));
        $goal->refresh();
        $this->assertSame('Meta atualizada', $goal->name);
        $this->assertSame(2000.0, (float) $goal->target_amount);
    }

    public function test_can_delete_goal(): void
    {
        $goal = FinancialGoal::create([
            'name' => 'Meta para excluir',
            'description' => null,
            'target_amount' => 500,
            'current_amount' => 0,
            'target_date' => now()->addMonths(3),
            'status' => 'active',
            'priority' => 'low',
            'color' => '#10B981',
            'icon' => 'target',
            'user_id' => $this->user->id,
            'contributions' => [],
        ]);

        $response = $this->actingAs($this->user)
            ->delete(route('goals.destroy', $goal));

        $response->assertRedirect(route('goals.index'));
        $this->assertDatabaseMissing('financial_goals', ['id' => $goal->id]);
    }

    public function test_can_add_contribution(): void
    {
        $goal = FinancialGoal::create([
            'name' => 'Meta com contribuição',
            'description' => null,
            'target_amount' => 1000,
            'current_amount' => 0,
            'target_date' => now()->addMonths(6),
            'status' => 'active',
            'priority' => 'medium',
            'color' => '#10B981',
            'icon' => 'target',
            'user_id' => $this->user->id,
            'contributions' => [],
        ]);

        $response = $this->actingAs($this->user)
            ->post(route('goals.add-contribution', $goal), [
                'amount' => 100,
                'description' => 'Primeira contribuição',
            ]);

        $response->assertRedirect();
        $goal->refresh();
        $this->assertSame(100.0, (float) $goal->current_amount);
        $this->assertCount(1, $goal->contributions ?? []);
    }

    public function test_can_mark_as_completed(): void
    {
        $goal = FinancialGoal::create([
            'name' => 'Meta ativa',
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

        $response = $this->actingAs($this->user)
            ->patch(route('goals.mark-completed', $goal));

        $response->assertRedirect();
        $goal->refresh();
        $this->assertSame('completed', $goal->status);
    }

    public function test_guest_cannot_create_goal(): void
    {
        $response = $this->post(route('goals.store'), [
            'name' => 'Meta',
            'target_amount' => 1000,
            'target_date' => now()->addYear()->format('Y-m-d'),
            'priority' => 'medium',
        ]);

        $response->assertRedirect(route('login'));
    }

    public function test_user_cannot_update_another_users_goal(): void
    {
        $goal = FinancialGoal::create([
            'name' => 'Meta do outro',
            'description' => null,
            'target_amount' => 1000,
            'current_amount' => 0,
            'target_date' => now()->addYear(),
            'status' => 'active',
            'priority' => 'medium',
            'color' => '#10B981',
            'icon' => 'target',
            'user_id' => $this->otherUser->id,
            'contributions' => [],
        ]);

        $response = $this->actingAs($this->user)
            ->put(route('goals.update', $goal), [
                'name' => 'Tentativa de alteração',
                'target_amount' => 999,
                'target_date' => $goal->target_date->format('Y-m-d'),
                'priority' => 'high',
                'color' => $goal->color,
                'icon' => $goal->icon,
            ]);

        $response->assertForbidden();
        $goal->refresh();
        $this->assertSame('Meta do outro', $goal->name);
    }

    public function test_user_cannot_delete_another_users_goal(): void
    {
        $goal = FinancialGoal::create([
            'name' => 'Meta do outro',
            'description' => null,
            'target_amount' => 1000,
            'current_amount' => 0,
            'target_date' => now()->addYear(),
            'status' => 'active',
            'priority' => 'medium',
            'color' => '#10B981',
            'icon' => 'target',
            'user_id' => $this->otherUser->id,
            'contributions' => [],
        ]);

        $response = $this->actingAs($this->user)
            ->delete(route('goals.destroy', $goal));

        $response->assertForbidden();
        $this->assertDatabaseHas('financial_goals', ['id' => $goal->id]);
    }

    public function test_user_cannot_add_contribution_to_another_users_goal(): void
    {
        $goal = FinancialGoal::create([
            'name' => 'Meta do outro',
            'description' => null,
            'target_amount' => 1000,
            'current_amount' => 0,
            'target_date' => now()->addMonths(6),
            'status' => 'active',
            'priority' => 'medium',
            'color' => '#10B981',
            'icon' => 'target',
            'user_id' => $this->otherUser->id,
            'contributions' => [],
        ]);

        $response = $this->actingAs($this->user)
            ->post(route('goals.add-contribution', $goal), [
                'amount' => 50,
                'description' => 'Contribuição indevida',
            ]);

        $response->assertForbidden();
        $goal->refresh();
        $this->assertSame(0.0, (float) $goal->current_amount);
    }
}
