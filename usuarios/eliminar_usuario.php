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

$id = (int) ($_POST['id'] ?? 0);

if ($id <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'ID inválido.']);
    exit;
}

if ($id === (int) ($_SESSION['usuario_id'] ?? 0)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'No puedes eliminar tu propia cuenta.']);
    exit;
}

try {
    $stmt = Database::query(
        "SELECT id FROM usuarios WHERE id = :id LIMIT 1",
        [':id' => $id]
    );

    if (!$stmt->fetch()) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Usuario no encontrado.']);
        exit;
    }

    Database::query(
        "DELETE FROM usuarios WHERE id = :id",
        [':id' => $id]
    );

    logError('audit', "Usuario #$id eliminado", "DELETE FROM usuarios WHERE id=$id");

    echo json_encode(['success' => true, 'message' => 'Usuario eliminado correctamente.']);
} catch (PDOException $e) {
    logError('pdo', $e->getMessage(), "DELETE FROM usuarios WHERE id=$id");
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error al eliminar el usuario.']);
}
