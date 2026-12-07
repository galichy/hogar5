<?php
declare(strict_types=1);

use App\Core\Router;
use App\Modules\Auth\Controllers\ClientAuthController as C;
use App\Modules\Auth\Controllers\PasswordController as P;
use App\Modules\Auth\Controllers\StaffAuthController as S;

return static function (Router $r): void {
    // Asegurado: enlace mágico
    $r->get('/entrar', [C::class, 'showLogin'], ['auth' => 'guest']);
    $r->post('/entrar', [C::class, 'sendLink'], ['auth' => 'guest']);
    $r->get('/entrar/revisa', [C::class, 'checkEmail']);
    $r->get('/entrar/{token}', [C::class, 'confirm']);
    $r->post('/entrar/{token}', [C::class, 'consume']);
    $r->post('/salir', [C::class, 'logout']);

    // Mediador / equipo: contraseña + TOTP
    $r->get('/gestion/entrar', [S::class, 'showLogin'], ['auth' => 'guest']);
    $r->post('/gestion/entrar', [S::class, 'login'], ['auth' => 'guest']);
    $r->get('/gestion/2fa', [S::class, 'showTwoFactor']);
    $r->post('/gestion/2fa', [S::class, 'verifyTwoFactor']);
    $r->get('/gestion/2fa/configurar', [S::class, 'showSetup']);
    $r->post('/gestion/2fa/configurar', [S::class, 'confirmSetup']);

    $r->get('/gestion/recuperar', [P::class, 'forgot'], ['auth' => 'guest']);
    $r->post('/gestion/recuperar', [P::class, 'sendReset'], ['auth' => 'guest']);

    // Fijar contraseña (enlace de un solo uso)
    $r->get('/clave/{token}', [P::class, 'show']);
    $r->post('/clave/{token}', [P::class, 'store']);
};
