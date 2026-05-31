<?php

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/helpers/session.php';
require_once __DIR__ . '/helpers/logger.php';

header('Content-Type: application/json; charset=utf-8');

iniciarSesion();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método no permitido.']);
    exit;
}

$rut          = trim($_POST['rut'] ?? '');
$passwordActual = $_POST['password_actual'] ?? '';
$passwordNueva  = $_POST['password_nueva'] ?? '';

$errores = [];

if ($rut === '') {
    $errores[] = 'El RUT es obligatorio.';
} elseif (!validarRut($rut)) {
    $errores[] = 'El RUT ingresado no es válido.';
}

if ($passwordActual === '') {
    $errores[] = 'La contraseña actual es obligatoria.';
}

if ($passwordNueva === '') {
    $errores[] = 'La nueva contraseña es obligatoria.';
} elseif (!validarPassword($passwordNueva)) {
    $errores[] = 'La nueva contraseña debe tener al menos 8 caracteres, una mayúscula, una minúscula, un número y un carácter especial.';
}

if (!empty($errores)) {
    logError('validation', implode(' ', $errores), "cambiar_password.php rut=$rut");
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => implode(' ', $errores)]);
    exit;
}

try {

    $stmt = Database::query(
        "SELECT id, rut, nombres, password_hash, activo FROM usuarios WHERE rut = :rut LIMIT 1",
        [':rut' => $rut]
    );

    $usuario = $stmt->fetch();

    if (!$usuario) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Credenciales incorrectas.']);
        exit;
    }

    if (!$usuario['activo']) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'La cuenta está desactivada.']);
        exit;
    }

    if (!password_verify($passwordActual, $usuario['password_hash'])) {
        logError('auth', "Cambio de contraseña fallido: RUT $rut — contraseña actual incorrecta", "cambiar_password.php rut=$rut", (int) $usuario['id']);
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Credenciales incorrectas.']);
        exit;
    }

    $hash = password_hash($passwordNueva, PASSWORD_BCRYPT, ['cost' => 12]);

    Database::query(
        "UPDATE usuarios SET password_hash = :hash WHERE id = :id",
        [':hash' => $hash, ':id' => $usuario['id']]
    );

    logError('audit', "Contraseña cambiada exitosamente para RUT $rut (usuario #{$usuario['id']})", "cambiar_password.php rut=$rut", (int) $usuario['id']);

    echo json_encode(['success' => true, 'message' => 'Contraseña actualizada correctamente.']);

} catch (PDOException $e) {
    logError('pdo', $e->getMessage(), "cambiar_password.php rut=$rut");
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error al cambiar la contraseña.']);
}

function validarRut(string $rut): bool
{
    $rut = str_replace(['.', '-', ' '], '', $rut);
    $rut = strtoupper($rut);

    if (strlen($rut) < 8 || strlen($rut) > 9) {
        return false;
    }

    $cuerpo = substr($rut, 0, -1);
    $dv     = substr($rut, -1);

    if (!ctype_digit($cuerpo)) {
        return false;
    }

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

function validarPassword(string $password): bool
{
    if (strlen($password) < 8) return false;
    if (!preg_match('/[A-Z]/', $password)) return false;
    if (!preg_match('/[a-z]/', $password)) return false;
    if (!preg_match('/[0-9]/', $password)) return false;
    if (!preg_match('/[^A-Za-z0-9]/', $password)) return false;
    return true;
}
