<?php

declare(strict_types=1);

/**
 * Cierre de sesión seguro.
 */

require_once __DIR__ . '/helpers/session.php';

iniciarSesion();
destruirSesion();

header('Location: index.php');
exit;
