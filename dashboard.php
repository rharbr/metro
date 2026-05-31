<?php

declare(strict_types=1);

/**
 * Dashboard protegido.
 * Solo accesible con sesión activa.
 */

require_once __DIR__ . '/helpers/session.php';
require_once __DIR__ . '/config/database.php';

iniciarSesion();
requiereAuth();

$nombre = $_SESSION['usuario_nombre'] ?? 'Usuario';
$rut    = $_SESSION['usuario_rut'] ?? '';

// Contar usuarios registrados (ejemplo)
$total = 0;
try {
    $total = (int) Database::query("SELECT COUNT(*) FROM usuarios")->fetchColumn();
} catch (PDOException $e) {
    // Silenciar en vista
}
?>
<!DOCTYPE html>
<html lang="es" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Sistema Metropolitano</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@4.0.0/dist/css/adminlte.min.css">
    <base href="<?= rtrim(dirname($_SERVER['SCRIPT_NAME']), '/') ?>/">
    <link rel="stylesheet" href="assets/css/app.css">
</head>
<body class="layout-fixed sidebar-expand-lg bg-body-tertiary">
<div class="app-wrapper">

    <!-- Navbar -->
    <nav class="app-header navbar navbar-expand bg-body">
        <div class="container-fluid">
            <ul class="navbar-nav">
                <li class="nav-item">
                    <a class="nav-link" data-lte-toggle="sidebar" href="#" role="button">
                        <i class="bi bi-list"></i>
                    </a>
                </li>
                <li class="nav-item d-none d-md-block">
                    <span class="nav-link">Dashboard</span>
                </li>
            </ul>
            <ul class="navbar-nav ms-auto">
                <li class="nav-item dropdown user-menu">
                    <a href="#" class="nav-link dropdown-toggle" data-bs-toggle="dropdown">
                        <i class="bi bi-person-circle fs-5"></i>
                        <span class="d-none d-md-inline ms-1"><?= htmlspecialchars($nombre) ?></span>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-lg dropdown-menu-end">
                        <li class="user-header text-bg-primary">
                            <i class="bi bi-person-circle fs-1"></i>
                            <p><?= htmlspecialchars($nombre) ?><small>RUT: <?= htmlspecialchars($rut) ?></small></p>
                        </li>
                        <li class="user-footer">
                            <a href="logout.php" class="btn btn-outline-danger btn-sm float-end">
                                <i class="bi bi-box-arrow-right me-1"></i>Cerrar sesión
                            </a>
                        </li>
                    </ul>
                </li>
            </ul>
        </div>
    </nav>

    <!-- Sidebar -->
    <aside class="app-sidebar bg-body-secondary shadow" data-bs-theme="dark">
        <div class="sidebar-brand">
            <a href="dashboard.php" class="brand-link">
                <span class="brand-text fw-light">Sistema Metropolitano</span>
            </a>
        </div>
        <div class="sidebar-wrapper">
            <nav class="mt-2">
                <ul class="nav sidebar-menu flex-column" data-lte-toggle="treeview" role="menu">
                    <li class="nav-item">
                        <a href="dashboard.php" class="nav-link active">
                            <i class="nav-icon bi bi-speedometer2"></i>
                            <p>Dashboard</p>
                        </a>
                    </li>
                    <li class="nav-header">SISTEMA</li>
                    <li class="nav-item">
                        <a href="usuarios/index.php" class="nav-link">
                            <i class="nav-icon bi bi-people"></i>
                            <p>Usuarios</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="logout.php" class="nav-link">
                            <i class="nav-icon bi bi-box-arrow-right"></i>
                            <p>Cerrar Sesión</p>
                        </a>
                    </li>
                </ul>
            </nav>
        </div>
    </aside>

    <!-- Contenido -->
    <main class="app-main">
        <div class="app-content-header">
            <div class="container-fluid">
                <div class="row">
                    <div class="col-sm-6">
                        <h3 class="mb-0">Dashboard</h3>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-end">
                            <li class="breadcrumb-item"><a href="dashboard.php">Inicio</a></li>
                            <li class="breadcrumb-item active">Dashboard</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>

        <div class="app-content">
            <div class="container-fluid">

                <div class="row">
                    <div class="col-lg-3 col-6">
                        <div class="small-box text-bg-primary">
                            <div class="inner">
                                <h3><?= $total ?></h3>
                                <p>Usuarios Registrados</p>
                            </div>
                            <div class="icon"><i class="bi bi-people"></i></div>
                        </div>
                    </div>
                    <div class="col-lg-3 col-6">
                        <div class="small-box text-bg-success">
                            <div class="inner">
                                <h3>1</h3>
                                <p>Sesiones Activas</p>
                            </div>
                            <div class="icon"><i class="bi bi-person-check"></i></div>
                        </div>
                    </div>
                    <div class="col-lg-3 col-6">
                        <div class="small-box text-bg-info">
                            <div class="inner">
                                <h3>PHP <?= PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION ?></h3>
                                <p>Versión PHP</p>
                            </div>
                            <div class="icon"><i class="bi bi-gear"></i></div>
                        </div>
                    </div>
                    <div class="col-lg-3 col-6">
                        <div class="small-box text-bg-secondary">
                            <div class="inner">
                                <h3>PostgreSQL</h3>
                                <p>Base de Datos</p>
                            </div>
                            <div class="icon"><i class="bi bi-database"></i></div>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title"><i class="bi bi-info-circle me-2"></i>Información del Usuario</h3>
                        <div class="card-tools">
                            <button type="button" class="btn btn-tool" data-lte-toggle="card-collapse">
                                <i data-lte-icon="collapse" class="bi bi-minus"></i>
                                <i data-lte-icon="expand" class="bi bi-plus"></i>
                            </button>
                        </div>
                    </div>
                    <div class="card-body">
                        <table class="table table-borderless mb-0">
                            <tr>
                                <td class="fw-bold" style="width:150px">Nombre:</td>
                                <td><?= htmlspecialchars($nombre) ?></td>
                            </tr>
                            <tr>
                                <td class="fw-bold">RUT:</td>
                                <td><?= htmlspecialchars($rut) ?></td>
                            </tr>
                            <tr>
                                <td class="fw-bold">Sesión ID:</td>
                                <td class="text-secondary small"><?= session_id() ?></td>
                            </tr>
                        </table>
                    </div>
                </div>

            </div>
        </div>
    </main>

    <footer class="app-footer">
        <span>&copy; <?= date('Y') ?> Sistema Metropolitano</span>
    </footer>

</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.8/dist/umd/popper.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/admin-lte@4.0.0/dist/js/adminlte.min.js"></script>
</body>
</html>
