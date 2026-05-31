<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/session.php';
require_once __DIR__ . '/../helpers/logger.php';

header('Content-Type: application/json; charset=utf-8');

iniciarSesion();
requiereAuth();

try {
    $page     = max(1, (int) ($_GET['page'] ?? 1));
    $perPage  = max(1, min(100, (int) ($_GET['per_page'] ?? 10)));
    $search   = trim($_GET['search'] ?? '');
    $sort     = in_array($_GET['sort'] ?? '', ['rut', 'nombres', 'email', 'activo', 'ultimo_login', 'created_at'])
                ? $_GET['sort'] : 'id';
    $order    = strtoupper($_GET['order'] ?? 'ASC') === 'DESC' ? 'DESC' : 'ASC';

    $where  = '';
    $params = [];

    if ($search !== '') {
        $where = "WHERE (rut ILIKE :search OR nombres ILIKE :search2 OR email ILIKE :search3)";
        $params[':search']  = "%$search%";
        $params[':search2'] = "%$search%";
        $params[':search3'] = "%$search%";
    }

    $countSql = "SELECT COUNT(*) FROM usuarios $where";
    $total    = (int) Database::query($countSql, $params)->fetchColumn();

    $totalPages = max(1, (int) ceil($total / $perPage));
    $page       = min($page, $totalPages);
    $offset     = ($page - 1) * $perPage;

    $sortColumn = match ($sort) {
        'rut'          => 'rut',
        'nombres'      => 'nombres',
        'email'        => 'email',
        'activo'       => 'activo',
        'ultimo_login' => 'ultimo_login',
        'created_at'   => 'created_at',
        default        => 'id',
    };

    $sql = "SELECT id, rut, nombres, email, activo, ultimo_login, created_at
            FROM usuarios $where
            ORDER BY $sortColumn $order
            LIMIT :limit OFFSET :offset";

    $stmt = Database::getConnection()->prepare($sql);

    foreach ($params as $k => $v) {
        $stmt->bindValue($k, $v);
    }
    $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();

    $usuarios = $stmt->fetchAll();

    echo json_encode([
        'success'      => true,
        'data'         => $usuarios,
        'total'        => $total,
        'page'         => $page,
        'per_page'     => $perPage,
        'total_pages'  => $totalPages,
        'current_user' => (int) ($_SESSION['usuario_id'] ?? 0),
    ]);
} catch (PDOException $e) {
    logError('pdo', $e->getMessage(), "SELECT usuarios page=$page search=$search");
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error al obtener usuarios.',
    ]);
}
