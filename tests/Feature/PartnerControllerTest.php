<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Events\TransactionBeginning;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\Grammars\SQLiteGrammar;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class PartnerControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_link_is_bidirectional(): void
    {
        [$user, $target] = User::factory()->count(2)->create();

        $this->actingAs($user)
            ->post(route('partner.link'), ['partner_id' => $target->id])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success', 'Parceiro vinculado com sucesso!');

        $this->assertPartners($user, $target->id);
        $this->assertPartners($target, $user->id);
    }

    public function test_user_cannot_link_to_self_even_with_string_id(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('partner.link'), ['partner_id' => (string) $user->id])
            ->assertSessionHasErrors(['partner_id' => 'Você não pode ser parceiro de si mesmo.']);

        $this->assertPartners($user, null);
    }

    public function test_user_with_partner_cannot_link_another(): void
    {
        [$user, $current] = $this->couple();
        $other = User::factory()->create();

        $this->actingAs($user)
            ->post(route('partner.link'), ['partner_id' => $other->id])
            ->assertSessionHasErrors(['partner_id' => 'Você já possui um parceiro vinculado.']);

        $this->assertPartners($user, $current->id);
        $this->assertPartners($current, $user->id);
        $this->assertPartners($other, null);
    }

    public function test_cannot_link_target_that_has_partner(): void
    {
        [$target, $targetPartner] = $this->couple();
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('partner.link'), ['partner_id' => $target->id])
            ->assertSessionHasErrors(['partner_id' => 'Este usuário já possui um parceiro.']);

        $this->assertPartners($user, null);
        $this->assertPartners($target, $targetPartner->id);
    }

    public function test_link_checks_are_repeated_inside_the_transaction(): void
    {
        [$user, $target, $third] = User::factory()->count(3)->create();

        // Outra requisição vincula o alvo depois da entrada no controller
        Event::listen(TransactionBeginning::class, function () use ($target, $third) {
            DB::table('users')->where('id', $target->id)->update(['partner_id' => $third->id]);
        });

        $this->actingAs($user)
            ->post(route('partner.link'), ['partner_id' => $target->id])
            ->assertSessionHasErrors(['partner_id' => 'Este usuário já possui um parceiro.']);

        $this->assertPartners($user, null);
        $this->assertPartners($target, $third->id);
    }

    public function test_link_rolls_back_when_the_second_write_fails(): void
    {
        [$user, $target] = User::factory()->count(2)->create();
        $this->failOnSecondUpdate();

        $this->actingAs($user)
            ->post(route('partner.link'), ['partner_id' => $target->id])
            ->assertStatus(500);

        $this->assertPartners($user, null);
        $this->assertPartners($target, null);
    }

    public function test_unlink_is_bidirectional(): void
    {
        [$user, $partner] = $this->couple();

        $this->actingAs($user)
            ->delete(route('partner.unlink'))
            ->assertSessionHas('success', 'Parceiro desvinculado com sucesso!');

        $this->assertPartners($user, null);
        $this->assertPartners($partner, null);
    }

    public function test_unlink_keeps_other_side_that_points_to_someone_else(): void
    {
        [$other, $third] = $this->couple();
        $user = User::factory()->create(['partner_id' => $other->id]);

        $this->actingAs($user)->delete(route('partner.unlink'))->assertSessionHasNoErrors();

        $this->assertPartners($user, null);
        $this->assertPartners($other, $third->id);
        $this->assertPartners($third, $other->id);
    }

    public function test_unlink_without_partner_returns_error(): void
    {
        $this->actingAs(User::factory()->create())
            ->delete(route('partner.unlink'))
            ->assertSessionHasErrors(['partner' => 'Você não possui um parceiro vinculado.']);
    }

    public function test_unlink_rolls_back_when_the_second_write_fails(): void
    {
        [$user, $partner] = $this->couple();
        $this->failOnSecondUpdate();

        $this->actingAs($user)->delete(route('partner.unlink'))->assertStatus(500);

        $this->assertPartners($user, $partner->id);
        $this->assertPartners($partner, $user->id);
    }

    public function test_link_and_unlink_lock_both_users_in_id_order(): void
    {
        [$first, $second] = User::factory()->count(2)->create();

        // O SQLite ignora lockForUpdate; a gramática abaixo o torna visível no SQL
        $connection = DB::connection();
        $connection->setQueryGrammar(new class($connection) extends SQLiteGrammar
        {
            protected function compileLock(Builder $query, $value)
            {
                return $value ? '/* for update */' : '';
            }
        });

        $locked = [];
        DB::listen(function ($query) use (&$locked) {
            if (str_contains($query->sql, '/* for update */')) {
                $locked[] = $query->sql;
            }
        });

        // O maior id faz o pedido, para a ordem não depender de quem pede
        $this->actingAs($second)->post(route('partner.link'), ['partner_id' => $first->id]);
        $this->actingAs($second->fresh())->delete(route('partner.unlink'));

        $this->assertCount(2, $locked);
        foreach ($locked as $sql) {
            $this->assertStringContainsString('order by "id" asc', $sql);
        }
    }

    public function test_search_is_rate_limited(): void
    {
        [$user, $target] = User::factory()->count(2)->create();
        $this->actingAs($user);

        for ($i = 0; $i < 10; $i++) {
            $this->postJson(route('partner.search'), ['email' => $target->email])->assertOk();
        }

        $this->postJson(route('partner.search'), ['email' => $target->email])
            ->assertStatus(429)
            ->assertHeader('Retry-After')
            ->assertJson(['error' => 'Muitas tentativas. Aguarde um minuto e tente novamente.']);

        // O limite é por usuário
        $this->actingAs($target)
            ->postJson(route('partner.search'), ['email' => $user->email])
            ->assertOk();
    }

    public function test_link_is_rate_limited(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('partner.link'), ['partner_id' => $user->id])->assertRedirect();
        }

        $message = 'Muitas tentativas. Aguarde um momento e tente novamente.';

        // Na tela (Inertia) volta com o erro, sem abrir a resposta crua num modal
        $this->from(route('partner.index'))
            ->withHeader('X-Inertia', 'true')
            ->post(route('partner.link'), ['partner_id' => $user->id])
            ->assertStatus(303)
            ->assertRedirect(route('partner.index'))
            ->assertHeader('Retry-After')
            ->assertSessionHasErrors(['http_error' => $message]);

        $this->flushHeaders()->postJson(route('partner.link'), ['partner_id' => $user->id])
            ->assertStatus(429)
            ->assertHeader('Retry-After');
    }

    /** @return array{0: User, 1: User} */
    private function couple(): array
    {
        [$a, $b] = User::factory()->count(2)->create();
        $a->update(['partner_id' => $b->id]);
        $b->update(['partner_id' => $a->id]);

        return [$a, $b];
    }

    private function assertPartners(User $user, ?int $partnerId): void
    {
        $this->assertSame($partnerId, $user->fresh()->partner_id);
    }

    private function failOnSecondUpdate(): void
    {
        $updates = 0;
        User::updating(function () use (&$updates) {
            if (++$updates === 2) {
                throw new \RuntimeException('falha simulada');
            }
        });
    }
}
