<?php

use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    // Listeners já mapeados em EventServiceProvider::$listen — evita registro duplicado
    ->withEvents(discover: false)
    ->withMiddleware(function (Middleware $middleware): void {
        // Global e antes dos demais: alcança também rota inexistente e modo de manutenção
        $middleware->prepend(\App\Http\Middleware\SecurityHeaders::class);

        // A lista de proxies vem de config/trustedproxy.php. X-Forwarded-Host e -Prefix ficam de fora:
        // um proxy que repassa o do visitante permitiria trocar o endereço dos links (ex.: nova senha).
        $middleware->trustProxies(headers: Request::HEADER_X_FORWARDED_FOR
            | Request::HEADER_X_FORWARDED_PORT
            | Request::HEADER_X_FORWARDED_PROTO);

        $middleware->web(append: [
            \App\Http\Middleware\HandleInertiaRequests::class,
            \Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets::class,
            // Só atua no cadastro e na recuperação de senha (rotas do Fortify)
            \Illuminate\Routing\Middleware\ThrottleRequests::class.':guest-forms',
        ]);

        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Troca as páginas de erro padrão do Laravel pela página Inertia `Error`.
        $exceptions->respond(function (Response $response, Throwable $e, Request $request): Response {
            // O login vem depois de um 419 quando a sessão expirou: preserva o aviso no redirect.
            if ($e instanceof AuthenticationException && $request->hasSession()) {
                $request->session()->reflash();
            }

            $status = $response->getStatusCode();

            // Respostas prontas (ex.: limites de partner.*) e JSON/API ficam como estão.
            if ($e instanceof HttpResponseException
                || $response instanceof JsonResponse
                || $request->expectsJson()
                || $request->is('api/*')
                || ! in_array($status, [403, 404, 419, 429, 500, 503], true)
                || ($status >= 500 && config('app.debug'))) {
                return $response;
            }

            try {
                // Numa gravação, o Inertia trata qualquer página sem `errors` como sucesso (mesmo com
                // status 4xx/5xx): volta com erro para cair no onError e preservar o formulário.
                if (! $request->isMethodSafe() && ($status === 419 || $request->hasHeader('X-Inertia'))) {
                    // Sem sessão não há como levar o erro: a resposta padrão não dispara onSuccess.
                    if (! $request->hasSession()) {
                        return $response;
                    }

                    // Motivo dado pela policy, quando houver
                    $cause = $e->getPrevious();
                    $reason = $cause instanceof AuthorizationException ? $cause->response()?->message() : null;

                    $message = match ($status) {
                        403 => $reason ?: 'Você não tem permissão para realizar esta ação.',
                        404 => 'O registro não foi encontrado. Ele pode ter sido removido.',
                        419 => 'Sua sessão expirou. Tente novamente.',
                        429 => 'Muitas tentativas. Aguarde um momento e tente novamente.',
                        503 => 'Sistema em manutenção. Tente novamente em instantes.',
                        default => 'Não foi possível concluir a operação. Tente novamente.',
                    };

                    // O Referer vem do cliente: só volta para endereços do próprio app.
                    $previous = url()->previous();
                    $target = parse_url($previous, PHP_URL_HOST) === $request->getHost() ? $previous : url('/');

                    // 303 para o Inertia seguir com GET também após PUT, PATCH e DELETE.
                    $redirect = redirect()->to($target, 303)
                        ->withErrors(['http_error' => $message])
                        ->with('error', $message);

                    if ($e instanceof HttpExceptionInterface) {
                        $redirect->headers->add($e->getHeaders());
                    }

                    return $redirect;
                }

                // Sem o middleware web (rota inexistente, manutenção) a versão dos assets não foi definida.
                Inertia::version(fn () => app(HandleInertiaRequests::class)->version($request));

                $props = ['status' => $status];

                // Se a tela para onde a gravação voltou também falhar, o erro precisa ir junto.
                if ($request->hasSession() && $request->session()->has('errors')) {
                    $props['errors'] = app(HandleInertiaRequests::class)->resolveValidationErrors($request);
                }

                $page = Inertia::render('Error', $props)
                    ->toResponse($request)
                    ->setStatusCode($status);

                // Mantém Retry-After e os cabeçalhos de limite.
                if ($e instanceof HttpExceptionInterface) {
                    $page->headers->add($e->getHeaders());
                }

                return $page;
            } catch (Throwable $failure) {
                // Falha ao montar a página (ex.: banco fora do ar): devolve a resposta original, sem laço.
                Log::error('Falha ao renderizar a página de erro', [
                    'status' => $status,
                    'exception' => $failure::class,
                ]);

                return $response;
            }
        });
    })->create();
