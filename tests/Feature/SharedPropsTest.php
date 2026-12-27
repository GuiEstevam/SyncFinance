<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SharedPropsTest extends TestCase
{
    use RefreshDatabase;

    private const AUTH_USER_KEYS = [
        'email',
        'email_verified_at',
        'id',
        'name',
        'profile_photo_path',
        'profile_photo_url',
        'theme_preference',
        'two_factor_enabled',
    ];

    public static function routes(): array
    {
        return [
            'dashboard' => ['/dashboard'],
            'transactions' => ['/transactions'],
            'categories' => ['/categories'],
            'profile' => ['/user/profile'],
        ];
    }

    #[DataProvider('routes')]
    public function test_auth_user_has_the_same_shape_without_partner_or_secrets(string $url): void
    {
        [$user, $partner] = $this->couple();

        $authUser = $this->props($this->actingAs($user)->get($url))['auth']['user'];

        $keys = array_keys($authUser);
        sort($keys);

        $this->assertSame(self::AUTH_USER_KEYS, $keys);
        $this->assertSame($user->id, $authUser['id']);
        $this->assertSame($user->name, $authUser['name']);
        $this->assertSame($user->email, $authUser['email']);
        $this->assertNotNull($authUser['email_verified_at']);
        $this->assertFalse($authUser['two_factor_enabled']);
    }

    public function test_dashboard_props_do_not_expose_the_partner_email(): void
    {
        [$user, $partner] = $this->couple();

        $props = $this->props($this->actingAs($user)->get('/dashboard'));

        $this->assertStringNotContainsString($partner->email, json_encode($props));
    }

    public function test_two_factor_secret_in_setup_keeps_the_flag_on_without_exposing_secrets(): void
    {
        // O formulário do Jetstream só mostra o QR Code e o campo de confirmação com a flag ligada.
        $user = User::factory()->create();
        $this->actingAs($user);

        // Primeira visita registra na sessão que o 2FA estava desligado.
        $this->get('/user/profile')->assertOk();

        $user->forceFill([
            'two_factor_secret' => encrypt('segredo-totp'),
            'two_factor_recovery_codes' => encrypt(json_encode(['codigo-reserva'])),
        ])->save();

        $authUser = $this->props($this->get('/user/profile'))['auth']['user'];

        $this->assertTrue($authUser['two_factor_enabled']);
        $this->assertArrayNotHasKey('two_factor_secret', $authUser);
        $this->assertArrayNotHasKey('two_factor_recovery_codes', $authUser);
    }

    public function test_confirmed_two_factor_is_reported_as_enabled(): void
    {
        $user = User::factory()->create();
        $user->forceFill([
            'two_factor_secret' => encrypt('segredo-totp'),
            'two_factor_confirmed_at' => now(),
        ])->save();

        $authUser = $this->props($this->actingAs($user)->get('/user/profile'))['auth']['user'];

        $this->assertTrue($authUser['two_factor_enabled']);
    }

    public function test_abandoned_two_factor_setup_is_reported_as_disabled_on_the_profile(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['two_factor_secret' => encrypt('segredo-totp')])->save();

        $authUser = $this->props($this->actingAs($user)->get('/user/profile'))['auth']['user'];

        $this->assertFalse($authUser['two_factor_enabled']);
    }

    public function test_guest_receives_null_auth_user(): void
    {
        $props = $this->props($this->get('/'));

        $this->assertNull($props['auth']['user']);
    }

    /**
     * @return array{0: User, 1: User}
     */
    private function couple(): array
    {
        $partner = User::factory()->create(['email' => 'parceiro@example.test']);
        $user = User::factory()->create(['partner_id' => $partner->id]);
        $partner->update(['partner_id' => $user->id]);

        return [$user, $partner];
    }

    private function props(TestResponse $response): array
    {
        $response->assertOk();

        return json_decode(json_encode($response->viewData('page')), true)['props'];
    }
}
