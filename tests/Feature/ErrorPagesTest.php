<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Foundation\MaintenanceMode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Inertia\Testing\AssertableInertia as Assert;
use RuntimeException;
use Tests\TestCase;

class ErrorPagesTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'detalhe-interno-secreto';

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        config(['app.debug' => false]);

        Route::middleware('web')->prefix('_erros')->group(function () {
            Route::get('403', fn () => throw new AuthorizationException(self::SECRET));
            Route::get('429', fn () => 'ok')->middleware('throttle:1,1');
            Route::get('500', fn () => throw new RuntimeException(self::SECRET));
            Route::get('503', fn () => abort(503, self::SECRET));
            Route::post('grava-403', fn () => abort(403, self::SECRET));
            Route::post('grava-429', fn () => 'ok')->middleware('throttle:1,1');
            Route::match(['post', 'put', 'patch', 'delete'], 'grava-500', fn () => throw new RuntimeException(self::SECRET));
            Route::get('tela', fn () => Inertia::render('Welcome'));
            Route::get('registro/{user}', fn (User $user) => 'ok');
            Route::match(['post', 'put'], '419', fn () => throw new TokenMismatchException(self::SECRET));
            Route::get('protegida', fn () => 'ok')->middleware('auth');
        });
    }

    private function assertErrorPage($response, int $status): void
    {
        $response->assertStatus($status)
            ->assertDontSee(self::SECRET)
            ->assertInertia(fn (Assert $page) => $page->component('Error')->where('status', $status));
    }

    public function test_403_renders_error_page(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/_erros/403');

        $this->assertErrorPage($response, 403);
        $response->assertInertia(fn (Assert $page) => $page->where('auth.user.id', $user->id));
    }

    public function test_404_of_unknown_route_renders_error_page_without_shared_props(): void
    {
        $response = $this->get('/rota-que-nao-existe');

        $this->assertErrorPage($response, 404);
        $response->assertInertia(fn (Assert $page) => $page->missing('auth')->missing('flash'));
    }

    public function test_429_renders_error_page_and_keeps_retry_after(): void
    {
        $this->get('/_erros/429')->assertOk();

        $response = $this->get('/_erros/429');

        $this->assertErrorPage($response, 429);
        $response->assertHeader('Retry-After');
    }

    public function test_500_and_503_render_error_page_without_exception_message(): void
    {
        $this->assertErrorPage($this->get('/_erros/500'), 500);
        $this->assertErrorPage($this->get('/_erros/503'), 503);
    }

    public function test_maintenance_mode_renders_error_page(): void
    {
        $this->mock(MaintenanceMode::class, function ($mock) {
            $mock->shouldReceive('active')->andReturnTrue();
            $mock->shouldReceive('data')->andReturn(['status' => 503, 'retry' => 60]);
        });

        $response = $this->get('/');

        $this->assertErrorPage($response, 503);
        $response->assertHeader('Retry-After', '60');
    }

    public function test_500_keeps_default_response_when_debug_is_on(): void
    {
        config(['app.debug' => true]);

        $this->get('/_erros/500')
            ->assertStatus(500)
            ->assertSee(self::SECRET)
            ->assertDontSee('&quot;component&quot;:&quot;Error&quot;', false);
    }

    public function test_inertia_request_receives_inertia_error_response(): void
    {
        $this->get('/rota-que-nao-existe', ['X-Inertia' => 'true'])
            ->assertStatus(404)
            ->assertHeader('X-Inertia', 'true')
            ->assertJsonPath('component', 'Error')
            ->assertJsonPath('props.status', 404);
    }

    public function test_419_redirects_back_with_error_flash(): void
    {
        foreach (['post', 'put'] as $method) {
            $this->from('/_erros/protegida')
                ->{$method}('/_erros/419', [], ['X-Inertia' => 'true'])
                ->assertStatus(303)
                ->assertRedirect('/_erros/protegida')
                ->assertSessionHas('error', 'Sua sessão expirou. Tente novamente.')
                ->assertSessionHasErrors(['http_error' => 'Sua sessão expirou. Tente novamente.']);
        }
    }

    public function test_419_does_not_redirect_to_external_referer(): void
    {
        $this->from('https://outro-site.example/pagina')
            ->post('/_erros/419')
            ->assertStatus(303)
            ->assertRedirect('/');
    }

    public function test_419_warning_survives_the_redirect_to_login(): void
    {
        $this->from('/_erros/protegida')->post('/_erros/419');

        $this->get('/_erros/protegida')->assertRedirect('/login');

        $this->get('/login')->assertInertia(
            fn (Assert $page) => $page->where('flash.error', 'Sua sessão expirou. Tente novamente.')
                ->where('errors.http_error', 'Sua sessão expirou. Tente novamente.')
        );
    }

    private function assertBackWithError($response, string $message): void
    {
        $response->assertStatus(303)
            ->assertRedirect('/_erros/tela')
            ->assertDontSee(self::SECRET)
            ->assertSessionHas('error', $message)
            ->assertSessionHasErrors(['http_error' => $message]);
    }

    private function inertiaWrite(string $method, string $uri)
    {
        return $this->from('/_erros/tela')->{$method}($uri, [], ['X-Inertia' => 'true']);
    }

    public function test_inertia_write_with_403_goes_back_with_errors(): void
    {
        $this->assertBackWithError(
            $this->inertiaWrite('post', '/_erros/grava-403'),
            'Você não tem permissão para realizar esta ação.'
        );

        $this->get('/_erros/tela')->assertInertia(
            fn (Assert $page) => $page->component('Welcome')
                ->where('errors.http_error', 'Você não tem permissão para realizar esta ação.')
        );
    }

    public function test_inertia_write_with_429_goes_back_with_errors_and_retry_after(): void
    {
        $this->inertiaWrite('post', '/_erros/grava-429')->assertOk();

        $response = $this->inertiaWrite('post', '/_erros/grava-429');

        $this->assertBackWithError($response, 'Muitas tentativas. Aguarde um momento e tente novamente.');
        $response->assertHeader('Retry-After');

        $this->get('/_erros/tela')->assertInertia(fn (Assert $page) => $page->has('errors.http_error'));
    }

    public function test_inertia_write_with_500_goes_back_with_errors(): void
    {
        foreach (['post', 'put', 'patch', 'delete'] as $method) {
            $this->assertBackWithError(
                $this->inertiaWrite($method, '/_erros/grava-500'),
                'Não foi possível concluir a operação. Tente novamente.'
            );
        }

        $this->get('/_erros/tela')
            ->assertDontSee(self::SECRET)
            ->assertInertia(fn (Assert $page) => $page->has('errors.http_error'));
    }

    public function test_errors_after_failed_write_respect_the_error_bag(): void
    {
        $this->inertiaWrite('post', '/_erros/grava-500');

        $this->get('/_erros/tela', ['X-Inertia-Error-Bag' => 'updatePassword'])->assertInertia(
            fn (Assert $page) => $page->has('errors.updatePassword.http_error')
        );
    }

    public function test_error_page_keeps_errors_when_previous_screen_also_fails(): void
    {
        $this->inertiaWrite('post', '/_erros/grava-500');

        $response = $this->get('/_erros/registro/999999');

        $this->assertErrorPage($response, 404);
        $response->assertInertia(fn (Assert $page) => $page->has('errors.http_error'));
    }

    public function test_inertia_write_without_session_keeps_default_response(): void
    {
        $this->inertiaWrite('post', '/rota-que-nao-existe')
            ->assertNotFound()
            ->assertHeaderMissing('X-Inertia');
    }

    public function test_inertia_write_with_500_is_not_changed_when_debug_is_on(): void
    {
        config(['app.debug' => true]);

        $this->inertiaWrite('post', '/_erros/grava-500')
            ->assertStatus(500)
            ->assertHeaderMissing('X-Inertia')
            ->assertSessionHasNoErrors();
    }

    public function test_json_responses_are_not_changed(): void
    {
        $this->getJson('/rota-que-nao-existe')->assertNotFound()->assertHeaderMissing('X-Inertia')->assertJsonStructure(['message']);
        $this->getJson('/_erros/500')->assertStatus(500)->assertExactJson(['message' => 'Server Error']);
    }

    public function test_failure_while_rendering_error_page_falls_back_to_default_response(): void
    {
        Inertia::share('quebrada', fn () => throw new RuntimeException(self::SECRET));

        $this->get('/_erros/500')
            ->assertStatus(500)
            ->assertDontSee(self::SECRET)
            ->assertDontSee('&quot;component&quot;:&quot;Error&quot;', false);
    }
}
