<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/session.php';
require_once __DIR__ . '/../helpers/logger.php';

header('Content-Type: application/json; charset=utf-8');

iniciarSesion();
requiereAuth();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método no permitido.']);
    exit;
}

$rut     = trim($_POST['rut'] ?? '');
$nombres = trim($_POST['nombres'] ?? '');
$email   = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

$errores = [];

if ($rut === '') {
    $errores[] = 'El RUT es obligatorio.';
} elseif (!validarRut($rut)) {
    $errores[] = 'El RUT ingresado no es válido.';
}

if ($nombres === '') {
    $errores[] = 'El nombre es obligatorio.';
} elseif (mb_strlen($nombres) > 150) {
    $errores[] = 'El nombre no debe exceder 150 caracteres.';
}

if ($email === '') {
    $errores[] = 'El correo electrónico es obligatorio.';
} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errores[] = 'El correo electrónico no es válido.';
} elseif (mb_strlen($email) > 255) {
    $errores[] = 'El correo no debe exceder 255 caracteres.';
}

if ($password === '') {
    $errores[] = 'La contraseña es obligatoria.';
} elseif (!validarPassword($password)) {
    $errores[] = 'La contraseña debe tener al menos 8 caracteres, una mayúscula, una minúscula, un número y un carácter especial.';
}

if (!empty($errores)) {
    logError('validation', implode(' ', $errores), "guardar_usuario.php rut=$rut email=$email");
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => implode(' ', $errores)]);
    exit;
}

try {

    $stmt = Database::query(
        "SELECT id FROM usuarios WHERE rut = :rut LIMIT 1",
        [':rut' => $rut]
    );
    if ($stmt->fetch()) {
        http_response_code(409);
        echo json_encode(['success' => false, 'message' => 'El RUT ya está registrado.']);
        exit;
    }

    $stmt = Database::query(
        "SELECT id FROM usuarios WHERE email = :email LIMIT 1",
        [':email' => $email]
    );
    if ($stmt->fetch()) {
        http_response_code(409);
        echo json_encode(['success' => false, 'message' => 'El correo electrónico ya está registrado.']);
        exit;
    }

    $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);

    Database::query(
        "INSERT INTO usuarios (rut, password_hash, nombres, email, activo, created_at)
         VALUES (:rut, :hash, :nombres, :email, TRUE, NOW())",
        [
            ':rut'     => $rut,
            ':hash'    => $hash,
            ':nombres' => $nombres,
            ':email'   => $email,
        ]
    );

    logError('audit', "Usuario creado: rut=$rut email=$email", "INSERT INTO usuarios rut=$rut");

    echo json_encode(['success' => true, 'message' => 'Usuario guardado correctamente.']);
} catch (PDOException $e) {
    logError('pdo', $e->getMessage(), "INSERT INTO usuarios rut=$rut");
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error al guardar el usuario.']);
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
