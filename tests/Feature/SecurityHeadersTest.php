<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Contracts\Foundation\MaintenanceMode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Jetstream\Jetstream;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class SecurityHeadersTest extends TestCase
{
    use RefreshDatabase;

    private const LIMIT_MESSAGE = 'Muitas tentativas. Aguarde um momento e tente novamente.';

    /** Gravações limitadas por área: [limite por minuto, rotas [método, nome, parâmetros]] */
    private const LIMITS = [
        'comments' => [30, [
            ['post', 'comments.store', [999999]],
            ['patch', 'comments.update', [999999]],
            ['delete', 'comments.destroy', [999999]],
        ]],
        'goals' => [30, [
            ['post', 'goals.store', []],
            ['put', 'goals.update', [999999]],
            ['delete', 'goals.destroy', [999999]],
            ['post', 'goals.add-contribution', [999999]],
            ['patch', 'goals.mark-completed', [999999]],
        ]],
        'categories' => [30, [
            ['post', 'categories.store', []],
            ['put', 'categories.update', [999999]],
            ['delete', 'categories.destroy', [999999]],
            ['patch', 'categories.toggle', [999999]],
        ]],
        'settings' => [60, [
            ['patch', 'settings.update', []],
            ['patch', 'settings.update-notifications', []],
            ['patch', 'settings.update-approval', []],
            ['patch', 'settings.update-theme', []],
            ['patch', 'partner.auto-approve-settings', []],
        ]],
    ];

    /** Rotas de visitante limitadas por IP: rota => [tela, limite por minuto, limite por hora] */
    private const GUEST_LIMITS = [
        'register.store' => ['register', 10, 30],
        'password.email' => ['password.request', 5, 20],
        'password.update' => ['login', 10, 30],
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        config(['app.debug' => false]);
    }

    private function assertSecurityHeaders($response): void
    {
        $response->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=(), usb=()')
            ->assertHeaderMissing('Content-Security-Policy');
    }

    public function test_public_and_authenticated_pages_have_security_headers(): void
    {
        $this->assertSecurityHeaders($this->get('/')->assertOk());
        $this->assertSecurityHeaders($this->get('/login')->assertOk());
        $this->assertSecurityHeaders($this->get('/dashboard')->assertRedirect());

        $user = User::factory()->create();

        $this->assertSecurityHeaders($this->actingAs($user)->get('/dashboard')->assertOk());
    }

    public function test_error_responses_have_security_headers(): void
    {
        Route::middleware('web')->group(function () {
            Route::get('_cabecalhos/403', fn () => abort(403));
            Route::get('_cabecalhos/500', fn () => throw new RuntimeException('falha'));
        });

        $this->assertSecurityHeaders($this->get('/rota-que-nao-existe')->assertNotFound());
        $this->assertSecurityHeaders($this->get('/_cabecalhos/403')->assertForbidden());
        $this->assertSecurityHeaders($this->get('/_cabecalhos/500')->assertStatus(500));
        $this->assertSecurityHeaders($this->getJson('/rota-que-nao-existe')->assertNotFound());

        $maintenance = app(MaintenanceMode::class);
        $maintenance->activate([]);

        try {
            $this->assertSecurityHeaders($this->get('/')->assertStatus(503));
        } finally {
            $maintenance->deactivate();
        }
    }

    public function test_hsts_is_absent_outside_production(): void
    {
        $this->get('https://localhost/')->assertOk()->assertHeaderMissing('Strict-Transport-Security');
    }

    public function test_hsts_is_sent_in_production_over_https(): void
    {
        $this->app['env'] = 'production';

        $this->get('https://localhost/')
            ->assertOk()
            ->assertHeader('Strict-Transport-Security', 'max-age=31536000');
    }

    public function test_hsts_is_absent_in_production_over_http(): void
    {
        $this->app['env'] = 'production';

        $this->get('http://localhost/')->assertOk()->assertHeaderMissing('Strict-Transport-Security');
    }

    /** Requisição vinda de REMOTE_ADDR que se diz HTTPS; devolve a resposta em produção */
    private function forwardedRequest(?string $proxies, string $remoteAddr = '10.0.0.1')
    {
        $this->app['env'] = 'production';
        config(['trustedproxy.proxies' => $proxies]);

        return $this->withServerVariables(['REMOTE_ADDR' => $remoteAddr])
            ->get('http://localhost/', ['X-Forwarded-Proto' => 'https']);
    }

    public static function untrustedProxies(): array
    {
        return [
            'sem configuração' => [null],
            'outro IP' => ['192.168.0.1'],
            'outra rede' => ['172.16.0.0/12, 192.168.0.1'],
        ];
    }

    #[DataProvider('untrustedProxies')]
    public function test_forwarded_proto_is_ignored_without_trusted_proxy(?string $proxies): void
    {
        $this->forwardedRequest($proxies)->assertOk()->assertHeaderMissing('Strict-Transport-Security');

        $this->assertFalse(request()->isSecure());
    }

    public static function trustedProxies(): array
    {
        return [
            'um IP' => ['10.0.0.1'],
            'lista com espaços' => ['192.168.0.1, 10.0.0.1'],
            'faixa CIDR' => ['10.0.0.0/8'],
            'curinga' => ['*'],
        ];
    }

    #[DataProvider('trustedProxies')]
    public function test_forwarded_proto_is_respected_with_trusted_proxy(string $proxies): void
    {
        $this->forwardedRequest($proxies)
            ->assertOk()
            ->assertHeader('Strict-Transport-Security', 'max-age=31536000');

        $this->assertStringStartsWith('https://', url('/login'));
    }

    public function test_forwarded_host_and_prefix_are_ignored_even_from_trusted_proxy(): void
    {
        config(['trustedproxy.proxies' => '*']);

        $this->get('http://localhost/', ['X-Forwarded-Host' => 'invasor.example', 'X-Forwarded-Prefix' => '/invasor'])
            ->assertOk();

        $this->assertSame('http://localhost/login', url('/login'));
    }

    public function test_trusted_proxy_list_comes_from_environment_and_is_empty_by_default(): void
    {
        $original = $_SERVER['TRUSTED_PROXIES'] ?? null;

        try {
            $_SERVER['TRUSTED_PROXIES'] = '';
            $this->assertNull((require config_path('trustedproxy.php'))['proxies']);

            $_SERVER['TRUSTED_PROXIES'] = '10.0.0.1,10.0.0.0/8';
            $this->assertSame('10.0.0.1,10.0.0.0/8', (require config_path('trustedproxy.php'))['proxies']);
        } finally {
            if ($original === null) {
                unset($_SERVER['TRUSTED_PROXIES']);
            } else {
                $_SERVER['TRUSTED_PROXIES'] = $original;
            }
        }
    }

    public function test_guest_limit_counts_each_visitor_behind_trusted_proxy(): void
    {
        config(['trustedproxy.proxies' => '10.0.0.1']);
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.1']);
        $from = fn (string $ip) => $this->post(route('password.email'), [], ['X-Forwarded-For' => $ip]);

        for ($i = 0; $i < self::GUEST_LIMITS['password.email'][1]; $i++) {
            $from('203.0.113.1');
        }

        $from('203.0.113.1')->assertStatus(429);
        $this->assertNotSame(429, $from('203.0.113.2')->status());
    }

    public function test_guest_limit_ignores_forwarded_for_without_trusted_proxy(): void
    {
        config(['trustedproxy.proxies' => null]);

        for ($i = 0; $i < self::GUEST_LIMITS['password.email'][1]; $i++) {
            $this->post(route('password.email'), [], ['X-Forwarded-For' => "203.0.113.{$i}"]);
        }

        $this->post(route('password.email'), [], ['X-Forwarded-For' => '203.0.113.200'])->assertStatus(429);
    }

    public function test_welcome_does_not_expose_versions(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Welcome')
                ->missing('laravelVersion')
                ->missing('phpVersion'))
            ->assertDontSee(PHP_VERSION)
            ->assertDontSee(app()->version());
    }

    public static function areas(): array
    {
        return array_map(fn (string $area) => [$area], array_combine(array_keys(self::LIMITS), array_keys(self::LIMITS)));
    }

    /** Consome o limite da área alternando entre todas as rotas, que dividem o mesmo contador. */
    private function exhaust(string $area): void
    {
        [$limit, $routes] = self::LIMITS[$area];

        for ($i = 0; $i < $limit; $i++) {
            [$method, $name, $parameters] = $routes[$i % count($routes)];

            $this->assertNotSame(429, $this->{$method}(route($name, $parameters))->status(), "{$name} limitada cedo demais");
        }
    }

    #[DataProvider('areas')]
    public function test_inertia_write_over_the_limit_goes_back_with_warning(string $area): void
    {
        $this->actingAs(User::factory()->create());
        $this->exhaust($area);

        foreach (self::LIMITS[$area][1] as [$method, $name, $parameters]) {
            $this->from(route('dashboard'))
                ->{$method}(route($name, $parameters), [], ['X-Inertia' => 'true'])
                ->assertStatus(303)
                ->assertRedirect(route('dashboard'))
                ->assertSessionHasErrors(['http_error' => self::LIMIT_MESSAGE])
                ->assertHeader('Retry-After');
        }
    }

    #[DataProvider('areas')]
    public function test_json_write_over_the_limit_receives_message_in_portuguese(string $area): void
    {
        $this->actingAs(User::factory()->create());
        $this->exhaust($area);

        [$method, $name, $parameters] = self::LIMITS[$area][1][0];

        $response = $this->{$method.'Json'}(route($name, $parameters))
            ->assertStatus(429)
            ->assertExactJson(['message' => self::LIMIT_MESSAGE, 'error' => self::LIMIT_MESSAGE])
            ->assertHeader('Retry-After');

        $this->assertSecurityHeaders($response);
    }

    public function test_areas_have_separate_limits_per_user_and_reads_are_free(): void
    {
        $this->actingAs(User::factory()->create());
        $this->exhaust('comments');

        $this->post(route('goals.store'))->assertSessionHasErrors();
        $this->assertNotSame(429, $this->post(route('categories.store'))->status());
        $this->assertNotSame(429, $this->patch(route('settings.update-theme'))->status());

        $this->actingAs(User::factory()->create())
            ->postJson(route('comments.store', 999999))
            ->assertNotFound();
    }

    public function test_reads_are_not_limited(): void
    {
        $this->actingAs(User::factory()->create());

        foreach (['goals', 'categories', 'settings'] as $area) {
            $this->exhaust($area);
        }

        foreach (['goals.index', 'categories.index', 'settings.index'] as $name) {
            $this->get(route($name))->assertOk()->assertHeaderMissing('X-RateLimit-Limit');
        }
    }

    public static function guestRoutes(): array
    {
        return array_map(fn (string $name) => [$name], array_combine(array_keys(self::GUEST_LIMITS), array_keys(self::GUEST_LIMITS)));
    }

    private function exhaustGuest(string $name, ?int $attempts = null): void
    {
        $attempts ??= self::GUEST_LIMITS[$name][1];

        for ($i = 0; $i < $attempts; $i++) {
            $this->assertNotSame(429, $this->post(route($name))->status(), "{$name} limitada cedo demais");
        }
    }

    #[DataProvider('guestRoutes')]
    public function test_guest_form_over_the_limit_receives_429(string $name): void
    {
        $this->exhaustGuest($name);

        $this->assertSecurityHeaders(
            $this->post(route($name))->assertStatus(429)->assertHeader('Retry-After')
        );
    }

    #[DataProvider('guestRoutes')]
    public function test_guest_form_over_the_limit_shows_warning_on_screen_and_in_json(string $name): void
    {
        $this->exhaustGuest($name);
        $screen = route(self::GUEST_LIMITS[$name][0]);

        $this->from($screen)
            ->post(route($name), [], ['X-Inertia' => 'true'])
            ->assertStatus(303)
            ->assertRedirect($screen)
            ->assertSessionHasErrors(['http_error' => self::LIMIT_MESSAGE])
            ->assertHeader('Retry-After');

        $this->postJson(route($name))
            ->assertStatus(429)
            ->assertExactJson(['message' => self::LIMIT_MESSAGE, 'error' => self::LIMIT_MESSAGE]);
    }

    #[DataProvider('guestRoutes')]
    public function test_guest_form_also_has_an_hourly_limit(string $name): void
    {
        [, $perMinute, $perHour] = self::GUEST_LIMITS[$name];
        $this->freezeTime();

        for ($done = 0; $done < $perHour; $done += $perMinute) {
            $this->exhaustGuest($name, min($perMinute, $perHour - $done));
            $this->travel(61)->seconds();
        }

        $this->post(route($name))->assertStatus(429);

        $this->travel(1)->hours();
        $this->assertNotSame(429, $this->post(route($name))->status());
    }

    public function test_guest_limits_are_per_route_and_per_ip_and_screens_are_free(): void
    {
        $this->exhaustGuest('password.email');
        $this->post(route('password.email'))->assertStatus(429);

        foreach (['register', 'password.request', 'login'] as $name) {
            $this->get(route($name))->assertOk()->assertHeaderMissing('X-RateLimit-Limit');
        }

        $this->assertNotSame(429, $this->post(route('register.store'))->status());
        $this->assertNotSame(429, $this->post(route('password.update'))->status());

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.2']);
        $this->assertNotSame(429, $this->post(route('password.email'))->status());
    }

    public function test_normal_registration_still_works(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Pessoa Teste',
            'email' => 'nova@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'terms' => Jetstream::hasTermsAndPrivacyPolicyFeature(),
        ])->assertRedirect(route('dashboard', absolute: false));

        $this->assertAuthenticated();
    }

    public function test_normal_password_recovery_still_works(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->from(route('password.request'))
            ->post(route('password.email'), ['email' => $user->email])
            ->assertRedirect(route('password.request'))
            ->assertSessionHas('status');
        Notification::assertSentTo($user, ResetPassword::class);

        $this->post(route('password.update'), [
            'token' => Password::createToken($user),
            'email' => $user->email,
            'password' => 'nova-senha-segura',
            'password_confirmation' => 'nova-senha-segura',
        ])->assertRedirect(route('login'))->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('nova-senha-segura', $user->fresh()->password));
    }
}
