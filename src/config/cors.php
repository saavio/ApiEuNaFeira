<?php

return [

    // Rotas que recebem cabeçalhos CORS.
    'paths' => ['api/*', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['*'],

    // Em desenvolvimento liberamos qualquer origem (app web em localhost:porta
    // aleatória). Em produção, restrinja para os domínios do seu front.
    'allowed_origins' => ['*'],

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    // false porque a auth é via Bearer token (não usamos cookies de sessão).
    'supports_credentials' => false,

];
