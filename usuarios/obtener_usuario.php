<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/session.php';
require_once __DIR__ . '/../helpers/logger.php';

header('Content-Type: application/json; charset=utf-8');

iniciarSesion();
requiereAuth();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método no permitido.']);
    exit;
}

$id = (int) ($_GET['id'] ?? 0);

if ($id <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'ID inválido.']);
    exit;
}

try {
    $stmt = Database::query(
        "SELECT id, rut, nombres, email, activo FROM usuarios WHERE id = :id LIMIT 1",
        [':id' => $id]
    );
    $usuario = $stmt->fetch();

    if (!$usuario) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Usuario no encontrado.']);
        exit;
    }

    echo json_encode(['success' => true, 'data' => $usuario]);
} catch (PDOException $e) {
    logError('pdo', $e->getMessage(), "SELECT usuario id=$id");
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error al obtener usuario.']);
}
