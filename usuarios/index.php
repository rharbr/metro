<?php

declare(strict_types=1);

require_once __DIR__ . '/../helpers/session.php';

iniciarSesion();
requiereAuth();

$nombre = $_SESSION['usuario_nombre'] ?? 'Usuario';
$rut    = $_SESSION['usuario_rut'] ?? '';
?>
<!DOCTYPE html>
<html lang="es" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Usuarios - Sistema Metropolitano</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@4.0.0/dist/css/adminlte.min.css">
    <base href="<?= rtrim(dirname($_SERVER['SCRIPT_NAME']), '/') ?>/">
    <link rel="stylesheet" href="../assets/css/app.css">
    <style>
        .table-container { min-height: 300px; position: relative; }
        .table-loading { position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; background: rgba(0,0,0,0.3); z-index: 5; border-radius: inherit; }
        .cursor-pointer { cursor: pointer; }
        .sort-icon { font-size: .7rem; margin-left: 2px; opacity: 0.4; }
        .sort-icon.active { opacity: 1; }
        .pagination { margin-bottom: 0; }
    </style>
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
                    <span class="nav-link">Usuarios</span>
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
                            <a href="../logout.php" class="btn btn-outline-danger btn-sm float-end">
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
            <a href="../dashboard.php" class="brand-link">
                <span class="brand-text fw-light">Sistema Metropolitano</span>
            </a>
        </div>
        <div class="sidebar-wrapper">
            <nav class="mt-2">
                <ul class="nav sidebar-menu flex-column" data-lte-toggle="treeview" role="menu">
                    <li class="nav-item">
                        <a href="../dashboard.php" class="nav-link">
                            <i class="nav-icon bi bi-speedometer2"></i>
                            <p>Dashboard</p>
                        </a>
                    </li>
                    <li class="nav-header">SISTEMA</li>
                    <li class="nav-item">
                        <a href="../usuarios/index.php" class="nav-link active">
                            <i class="nav-icon bi bi-people"></i>
                            <p>Usuarios</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="../logout.php" class="nav-link">
                            <i class="nav-icon bi bi-box-arrow-right"></i>
                            <p>Cerrar Sesión</p>
                        </a>
                    </li>
                </ul>
            </nav>
        </div>
    </aside>

    <!-- Content -->
    <main class="app-main">
        <div class="app-content-header">
            <div class="container-fluid">
                <div class="row">
                    <div class="col-sm-6">
                        <h3 class="mb-0">Usuarios</h3>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-end">
                            <li class="breadcrumb-item"><a href="dashboard.php">Inicio</a></li>
                            <li class="breadcrumb-item active">Usuarios</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>

        <div class="app-content">
            <div class="container-fluid">

                <!-- Card -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="bi bi-people me-2"></i>Listado de Usuarios
                        </h3>
                        <div class="card-tools d-flex gap-2">
                            <div class="input-group input-group-sm" style="width: 220px;">
                                <input type="text" id="search-input" class="form-control" placeholder="Buscar rut, nombre o correo...">
                                <button class="btn btn-outline-secondary" type="button" id="search-btn" title="Buscar">
                                    <i class="bi bi-search"></i>
                                </button>
                                <button class="btn btn-outline-secondary" type="button" id="clear-btn" title="Limpiar">
                                    <i class="bi bi-x-lg"></i>
                                </button>
                            </div>
                            <button type="button" class="btn btn-primary btn-sm" id="btn-nuevo">
                                <i class="bi bi-plus-lg me-1"></i>Nuevo Usuario
                            </button>
                        </div>
                    </div>

                    <div class="card-body">
                        <div class="table-container">
                            <div class="table-loading d-none" id="table-loading">
                                <div class="text-center">
                                    <div class="spinner-border text-primary" role="status">
                                        <span class="visually-hidden">Cargando...</span>
                                    </div>
                                    <p class="mt-2 mb-0 text-muted">Cargando usuarios...</p>
                                </div>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-striped table-hover align-middle mb-0">
                                    <thead class="table-dark">
                                        <tr>
                                            <th style="width:50px;">#</th>
                                            <th class="cursor-pointer" data-sort="rut">
                                                RUT <i class="bi sort-icon bi-arrow-down-up"></i>
                                            </th>
                                            <th class="cursor-pointer" data-sort="nombres">
                                                Nombre <i class="bi sort-icon bi-arrow-down-up"></i>
                                            </th>
                                            <th class="cursor-pointer" data-sort="email">
                                                Correo <i class="bi sort-icon bi-arrow-down-up"></i>
                                            </th>
                                            <th class="cursor-pointer" data-sort="ultimo_login">
                                                Último Login <i class="bi sort-icon bi-arrow-down-up"></i>
                                            </th>
                                            <th class="cursor-pointer" data-sort="activo">
                                                Estado <i class="bi sort-icon bi-arrow-down-up"></i>
                                            </th>
                                            <th style="width:160px;">Acciones</th>
                                        </tr>
                                    </thead>
                                    <tbody id="tabla-body">
                                        <tr>
                                            <td colspan="7" class="text-center text-muted py-4">
                                                <i class="bi bi-hourglass-split me-2"></i>Cargando datos...
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <div class="card-footer d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <span class="text-muted small" id="info-total">Mostrando 0 registros</span>
                        <nav>
                            <ul class="pagination pagination-sm" id="pagination"></ul>
                        </nav>
                    </div>
                </div>

            </div>
        </div>
    </main>

    <footer class="app-footer">
        <span>&copy; <?= date('Y') ?> Sistema Metropolitano</span>
    </footer>

</div>

<!-- Modal Crear / Editar -->
<div class="modal fade" id="modal-usuario" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modal-title">Nuevo Usuario</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="form-usuario" autocomplete="off" novalidate>
                <input type="hidden" name="id" id="usuario-id" value="0">
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="usuario-rut" class="form-label">RUT <span class="text-danger">*</span></label>
                            <input type="text" id="usuario-rut" name="rut" class="form-control" placeholder="12.345.678-9" required maxlength="12">
                            <div id="rut-feedback" class="invalid-feedback"></div>
                        </div>
                        <div class="col-md-6">
                            <label for="usuario-email" class="form-label">Correo Electrónico <span class="text-danger">*</span></label>
                            <input type="email" id="usuario-email" name="email" class="form-control" placeholder="correo@ejemplo.com" required maxlength="255">
                            <div id="email-feedback" class="invalid-feedback"></div>
                        </div>
                        <div class="col-md-6">
                            <label for="usuario-nombres" class="form-label">Nombre Completo <span class="text-danger">*</span></label>
                            <input type="text" id="usuario-nombres" name="nombres" class="form-control" placeholder="Nombre del usuario" required maxlength="150">
                            <div id="nombres-feedback" class="invalid-feedback"></div>
                        </div>
                        <div class="col-md-6">
                            <label for="usuario-password" class="form-label" id="password-label">Contraseña <span class="text-danger">*</span></label>
                            <input type="password" id="usuario-password" name="password" class="form-control" placeholder="Mín. 8 caracteres" maxlength="100">
                            <div id="password-feedback" class="invalid-feedback"></div>
                            <small class="text-muted" id="password-helper">
                                Debe tener: mayúscula, minúscula, número y carácter especial.
                            </small>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary" id="btn-guardar">
                        <i class="bi bi-floppy me-1"></i>Guardar
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Toast container -->
<div class="toast-container position-fixed bottom-0 end-0 p-3" style="z-index: 9999;" id="toast-container"></div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.8/dist/umd/popper.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/admin-lte@4.0.0/dist/js/adminlte.min.js"></script>
<script src="../assets/js/usuarios.js"></script>
</body>
</html>
