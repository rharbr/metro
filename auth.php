<?php

declare(strict_types=1);

/**
 * Endpoint AJAX de autenticación.
 * Recibe RUT + contraseña por POST, valida contra PostgreSQL.
 * Retorna JSON.
 */

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/helpers/session.php';
require_once __DIR__ . '/helpers/logger.php';

header('Content-Type: application/json; charset=utf-8');

// Solo POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'msg' => 'Método no permitido.']);
    exit;
}

$rut     = trim($_POST['rut'] ?? '');
$password = $_POST['password'] ?? '';

// --- Validar campos requeridos ---
if ($rut === '' || $password === '') {
    logError('validation', 'RUT o contraseña vacíos en login');
    echo json_encode(['ok' => false, 'msg' => 'RUT y contraseña son obligatorios.']);
    exit;
}

// --- Validar formato RUT en backend ---
if (!validarRut($rut)) {
    logError('validation', "RUT inválido en login: $rut");
    echo json_encode(['ok' => false, 'msg' => 'RUT inválido.']);
    exit;
}

// --- Buscar usuario por RUT (prepared statement) ---
try {
    $stmt = Database::query(
        "SELECT id, rut, password_hash, nombres, activo FROM usuarios WHERE rut = :rut LIMIT 1",
        [':rut' => $rut]
    );
    $usuario = $stmt->fetch();
} catch (PDOException $e) {
    logError('pdo', $e->getMessage(), "SELECT usuarios rut=$rut");
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'Error interno del servidor.']);
    exit;
}

// --- Verificar existencia ---
if (!$usuario) {
    logError('audit', "Login fallido: RUT no encontrado ($rut)");
    echo json_encode(['ok' => false, 'msg' => 'RUT o contraseña incorrectos.']);
    exit;
}

// --- Verificar estado activo ---
if (!$usuario['activo']) {
    logError('audit', "Login fallido: cuenta desactivada #{$usuario['id']}");
    echo json_encode(['ok' => false, 'msg' => 'Cuenta desactivada. Contacte al administrador.']);
    exit;
}

// --- Verificar contraseña ---
if (!password_verify($password, $usuario['password_hash'])) {
    logError('audit', "Login fallido: contraseña incorrecta #{$usuario['id']}");
    echo json_encode(['ok' => false, 'msg' => 'RUT o contraseña incorrectos.']);
    exit;
}

// --- Login exitoso: iniciar sesión ---
iniciarSesion();

$_SESSION['usuario_id']    = (int) $usuario['id'];
$_SESSION['usuario_rut']   = $usuario['rut'];
$_SESSION['usuario_nombre'] = $usuario['nombres'];
$_SESSION['_regenerado']   = time();

session_regenerate_id(true);

// Actualizar último login
Database::query(
    "UPDATE usuarios SET ultimo_login = NOW() WHERE id = :id",
    [':id' => $usuario['id']]
);

logError('audit', "Login exitoso: #{$usuario['id']} {$usuario['nombres']}");

echo json_encode(['ok' => true, 'msg' => 'Inicio de sesión exitoso.', 'redirect' => 'dashboard.php']);
exit;

// =============================================================================
// FUNCIÓN DE VALIDACIÓN DE RUT (PHP)
// =============================================================================
function validarRut(string $rut): bool
{
    // Limpiar: eliminar puntos y guión
    $rut = str_replace(['.', '-', ' '], '', $rut);
    $rut = strtoupper($rut);

    // Debe tener entre 8 y 9 caracteres (7-8 dígitos + DV)
    if (strlen($rut) < 8 || strlen($rut) > 9) {
        return false;
    }

    $cuerpo = substr($rut, 0, -1);
    $dv     = substr($rut, -1);

    if (!ctype_digit($cuerpo)) {
        return false;
    }

    // Calcular dígito verificador
    $suma = 0;
    $multiplicador = 2;

    for ($i = strlen($cuerpo) - 1; $i >= 0; $i--) {
        $suma += (int) $cuerpo[$i] * $multiplicador;
        $multiplicador = $multiplicador === 7 ? 2 : $multiplicador + 1;
    }

    $resto = $suma % 11;
    $dvCalculado = 11 - $resto;

    if ($dvCalculado === 11) {
        $dvCalculado = '0';
    } elseif ($dvCalculado === 10) {
        $dvCalculado = 'K';
    } else {
        $dvCalculado = (string) $dvCalculado;
    }

    return $dv === $dvCalculado;
}
