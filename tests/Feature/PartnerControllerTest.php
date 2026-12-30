<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PartnerControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_unlink_is_bidirectional(): void
    {
        [$user, $partner] = $this->couple();

        $this->actingAs($user)
            ->delete(route('partner.unlink'))
            ->assertSessionHas('success', 'Parceiro desvinculado com sucesso!');

        $this->assertPartners($user, null);
        $this->assertPartners($partner, null);

        // A outra pessoa fica sabendo; quem desvinculou, não precisa de aviso
        $this->assertSame(['partner_unlinked'], $partner->notifications()->pluck('type')->all());
        $this->assertSame(0, $user->notifications()->count());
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
