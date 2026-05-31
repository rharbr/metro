<?php

declare(strict_types=1);

function logError(
    string $tipo,
    string $mensaje,
    ?string $sql = null,
    ?int $usuarioId = null
): void {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $usuarioId ??= (int) ($_SESSION['usuario_id'] ?? 0);

    try {
        Database::query(
            "INSERT INTO error_log (tipo, ip, usuario_id, error_sql, error_postgres)
             VALUES (:tipo, :ip, :usuario_id, :error_sql, :error_postgres)",
            [
                ':tipo'          => $tipo,
                ':ip'            => $ip,
                ':usuario_id'    => $usuarioId ?: null,
                ':error_sql'     => $sql,
                ':error_postgres' => $mensaje,
            ]
        );
    } catch (PDOException) {
    }
}
