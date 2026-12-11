<?php

$menu = [
    [
        'text' => '<i class="fas fa-clipboard-list"></i> Registros',
        'url' => '/itens',
    ],
    [
        'text' => '<i class="fas fa-sign-out-alt"></i> Registrar saída',
        'url' => '/itens/create?tipo=saida',
    ],
    [
        'text' => '<i class="fas fa-sign-in-alt"></i> Entrada externa',
        'url' => '/itens/create?tipo=entrada',
    ],
    [
        'text' => '<i class="fas fa-truck-loading"></i> A receber',
        'url' => '/receber',
    ],
];

$right_menu = [
    [
        // prédio em que o funcionário está (AppServiceProvider)
        'key' => 'predio',
    ],
    [
        // menu utilizado para views da biblioteca senhaunica-socialite.
        'key' => 'senhaunica-socialite',
    ],
    [
        'key' => 'laravel-tools',
    ],
    /* [ */
    /*     'text' => '<i class="fas fa-cog"></i>', */
    /*     'title' => 'Configurações', */
    /*     'target' => '_blank', */
    /*     'url' => config('app.url') . '/item1', */
    /*     'align' => 'right', */
    /* ], */
];

return [
    # valor default para a tag title, dentro da section title.
    # valor pode ser substituido pela aplicação.
    'title' => config('app.name'),

    # USP_THEME_SKIN deve ser colocado no .env da aplicação
    'skin' => env('USP_THEME_SKIN', 'uspdev'),

    # chave da sessão. Troque em caso de colisão com outra variável de sessão.
    'session_key' => 'laravel-usp-theme',

    # usado na tag base, permite usar caminhos relativos nos menus e demais elementos html
    # na versão 1 era dashboard_url
    'app_url' => config('app.url'),

    # login e logout
    'logout_method' => 'POST',
    'logout_url' => 'logout',
    'login_url' => 'login',

    # menus
    'menu' => $menu,
    'right_menu' => $right_menu,

    # mensagens flash - https://uspdev.github.io/laravel#31-mensagens-flash
    'mensagensFlash' => true,

    # container ou container-fluid
    'container' => 'container-fluid',

];
