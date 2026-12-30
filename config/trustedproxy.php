<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Proxies confiáveis
    |--------------------------------------------------------------------------
    |
    | Lida em tempo de requisição pelo middleware TrustProxies do framework.
    | IPs ou faixas CIDR separados por vírgula, ou `*` (confia em quem conectar:
    | só quando o app não é alcançável sem passar pelo proxy). Vazio: nenhum.
    | Os cabeçalhos aceitos são definidos em bootstrap/app.php.
    |
    */

    'proxies' => env('TRUSTED_PROXIES') ?: null,

];
