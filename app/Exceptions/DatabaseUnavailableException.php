<?php

namespace App\Exceptions;

use Illuminate\Http\Response;
use RuntimeException;

/**
 * Falha da checagem de saúde (/up). Responde 500 sem detalhes, inclusive com APP_DEBUG=true,
 * e não carrega a exceção original: a mensagem do driver traz host e usuário do banco.
 */
class DatabaseUnavailableException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Banco de dados indisponível');
    }

    /** O registro é feito por quem lança; evita duplicar no log. */
    public function report(): void
    {
        //
    }

    public function render(): Response
    {
        return new Response('Serviço indisponível.', 500, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
