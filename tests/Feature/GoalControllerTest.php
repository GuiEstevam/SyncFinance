<?php

namespace Tests\Feature;

use App\Models\FinancialGoal;
use App\Models\User;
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

    public function test_paused_goal_can_be_reactivated_and_the_rest_stays_the_same(): void
    {
        $goal = $this->goal(['status' => 'paused', 'current_amount' => 300, 'description' => 'Praia']);

        $this->actingAs($this->user)
            ->from(route('goals.index', ['status' => 'paused']))
            ->put(route('goals.update', $goal), ['status' => 'active'])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('goals.index', ['status' => 'paused']))
            ->assertSessionHas('updatedGoal', fn (array $updated) => $updated['id'] === $goal->id && $updated['status'] === 'active');

        $fresh = $goal->fresh();
        $this->assertSame(['active', 'Viagem', 'Praia', 300.0], [$fresh->status, $fresh->name, $fresh->description, (float) $fresh->current_amount]);

        $this->post(route('goals.add-contribution', $goal), ['amount' => 50])->assertSessionHasNoErrors();
        $this->assertSame(350.0, (float) $goal->fresh()->current_amount);
    }

    public function test_reactivating_a_goal_already_achieved_completes_it(): void
    {
        $goal = $this->goal(['status' => 'paused', 'current_amount' => 1000]);

        $this->actingAs($this->user)
            ->put(route('goals.update', $goal), ['status' => 'active'])
            ->assertSessionHas('updatedGoal', fn (array $updated) => $updated['status'] === 'completed');

        $this->assertSame('completed', $goal->fresh()->status);
    }

    public function test_goal_edited_from_the_dashboard_goes_back_to_the_dashboard(): void
    {
        $goal = $this->goal();

        $this->actingAs($this->user)
            ->from(route('dashboard'))
            ->put(route('goals.update', $goal), ['name' => 'Viagem longa'])
            ->assertRedirect(route('dashboard'));

        $this->assertSame('Viagem longa', $goal->fresh()->name);
    }

    public function test_screens_offer_the_actions_for_paused_goals_and_the_dashboard_handles_edit(): void
    {
        $source = fn (string $path) => file_get_contents(resource_path("js/{$path}"));

        $this->assertStringContainsString(
            "isGoalOpen = (goal) => goal.status === 'active' || goal.status === 'paused'",
            $source('utils/goalStatus.js')
        );
        $this->assertMatchesRegularExpression('/<div v-if="isGoalOpen\(goal\)"(?:(?!<\/div>).)*emit\(\'edit\', goal\)/s', $source('Components/GoalCard.vue'));

        $modal = $source('Components/ShowGoalModal.vue');
        $this->assertMatchesRegularExpression('/<div v-if="isGoalOpen\(localGoal\)"(?:(?!<\/div>).)*@click="handleEdit"/s', $modal);
        $this->assertMatchesRegularExpression('/<PrimaryButton v-if="localGoal\.status === \'paused\'"[^>]*@click="reactivate"/', $modal);

        $dashboard = $source('Pages/Dashboard.vue');
        $this->assertMatchesRegularExpression('/<ShowGoalModal\b[^>]*@edit="editGoal"/', $dashboard);
        $this->assertMatchesRegularExpression('/<GoalFormModal\b[^>]*:goal="goalToEdit"/', $dashboard);
    }

    public function test_goal_amounts_above_the_column_limit_or_with_extra_decimals_are_rejected(): void
    {
        $goal = $this->goal();

        $cases = [
            '100000000' => ['O valor alvo não pode passar de R$ 99.999.999,99.', 'O valor não pode passar de R$ 99.999.999,99.'],
            '10.555' => ['O valor alvo deve ter no máximo 2 casas decimais.', 'O valor deve ter no máximo 2 casas decimais.'],
        ];

        foreach ($cases as $amount => [$targetMessage, $message]) {
            $amount = (string) $amount;

            $this->actingAs($this->user)
                ->post(route('goals.store'), ['name' => 'Carro', 'target_amount' => $amount, 'priority' => 'low'])
                ->assertSessionHasErrors(['target_amount' => $targetMessage]);

            $this->actingAs($this->user)
                ->put(route('goals.update', $goal), ['target_amount' => $amount])
                ->assertSessionHasErrors(['target_amount' => $targetMessage]);

            $this->actingAs($this->user)
                ->post(route('goals.add-contribution', $goal), ['amount' => $amount])
                ->assertSessionHasErrors(['amount' => $message]);
        }

        $this->assertDatabaseCount('financial_goals', 1);
        $goal->refresh();
        $this->assertSame(1000.0, (float) $goal->target_amount);
        $this->assertSame(0.0, (float) $goal->current_amount);
        $this->assertSame([], $goal->contributions);
    }

    public function test_contribution_that_overflows_the_goal_total_is_rejected_without_saving(): void
    {
        $history = [['amount' => 99999999.00, 'date' => now()->toDateString(), 'created_by' => $this->user->id]];
        $goal = $this->goal([
            'target_amount' => 99999999.99,
            'current_amount' => 99999999.00,
            'contributions' => $history,
        ]);

        $this->actingAs($this->user)
            ->post(route('goals.add-contribution', $goal), ['amount' => '1.00'])
            ->assertSessionHasErrors([
                'amount' => 'Com esse valor, o total da meta passaria de R$ 99.999.999,99.',
            ]);

        $goal->refresh();
        $this->assertSame('99999999.00', $goal->current_amount);
        $this->assertCount(1, $goal->contributions);
        $this->assertSame('active', $goal->status);
    }

    public function test_contribution_can_take_the_goal_total_to_the_limit(): void
    {
        $goal = $this->goal(['target_amount' => 99999999.99, 'current_amount' => 99999999.00]);

        $this->actingAs($this->user)
            ->post(route('goals.add-contribution', $goal), ['amount' => '0.99'])
            ->assertSessionHasNoErrors();

        $this->assertSame('99999999.99', $goal->fresh()->current_amount);
    }

    private function goal(array $attributes = []): FinancialGoal
    {
        return FinancialGoal::create($attributes + [
            'name' => 'Viagem',
            'target_amount' => 1000,
            'current_amount' => 0,
            'status' => 'active',
            'priority' => 'medium',
            'color' => '#10B981',
            'icon' => 'flag-outline',
            'user_id' => $this->user->id,
            'contributions' => [],
        ]);
    }
}
