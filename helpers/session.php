<?php

declare(strict_types=1);

/**
 * Inicia la sesión con parámetros seguros.
 */
function iniciarSesion(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    session_set_cookie_params([
        'lifetime' => 7200,
        'path'     => '/',
        'secure'   => !empty($_SERVER['HTTPS']),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_name('sid_metro');
    session_start();

    // Regenerar ID cada 5 minutos
    $ultima = $_SESSION['_regenerado'] ?? 0;
    if (time() - $ultima > 300) {
        session_regenerate_id(true);
        $_SESSION['_regenerado'] = time();
    }
}

/**
 * Verifica si hay sesión activa.
 */
function sesionActiva(): bool
{
    return !empty($_SESSION['usuario_id']);
}

/**
 * Redirige si no hay sesión.
 */
function requiereAuth(): void
{
    if (!sesionActiva()) {
        header('Location: index.php');
        exit;
    }
}

/**
 * Destruye la sesión.
 */
function destruirSesion(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 3600, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }

    session_destroy();
}
