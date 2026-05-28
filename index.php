<?php

declare(strict_types=1);

/**
 * Pantalla de login.
 * Si ya hay sesión activa, redirige al dashboard.
 */

require_once __DIR__ . '/helpers/session.php';

iniciarSesion();

if (sesionActiva()) {
    header('Location: dashboard.php');
    exit;
}

?>
<!DOCTYPE html>
<html lang="es" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar Sesión - Sistema Metropolitano</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@4.0.0/dist/css/adminlte.min.css">
    <base href="<?= rtrim(dirname($_SERVER['SCRIPT_NAME']), '/') ?>/">
    <link rel="stylesheet" href="assets/css/app.css">
</head>
<body class="bg-body-tertiary">
<div class="d-flex align-items-center justify-content-center min-vh-100">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-12 col-sm-10 col-md-8 col-lg-5 col-xl-4">

                <div class="text-center mb-4">
                    <i class="bi bi-hospital text-primary" style="font-size: 3rem;"></i>
                    <h4 class="mt-2 fw-light">Sistema Metropolitano</h4>
                </div>

                <div class="card shadow-sm">
                    <div class="card-body p-4">

                        <!-- Mensaje de error (oculto por defecto) -->
                        <div id="login-error" class="alert alert-danger d-none"></div>

                        <form id="login-form" autocomplete="off">
                            <div class="mb-3">
                                <label for="rut" class="form-label">RUT</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-person-badge"></i></span>
                                    <input type="text" id="rut" name="rut"
                                           class="form-control"
                                           placeholder="12.345.678-9"
                                           autofocus>
                                </div>
                                <div id="rut-feedback" class="invalid-feedback"></div>
                            </div>

                            <div class="mb-4">
                                <label for="password" class="form-label">Contraseña</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-lock"></i></span>
                                    <input type="password" id="password" name="password"
                                           class="form-control"
                                           placeholder="Ingrese su contraseña">
                                </div>
                            </div>

                            <button type="submit" id="btn-login" class="btn btn-primary w-100">
                                <i class="bi bi-box-arrow-in-right me-2"></i>Ingresar
                            </button>
                        </form>

                    </div>
                </div>

                <p class="text-center text-secondary small mt-3">
                    &copy; <?= date('Y') ?> Sistema Metropolitano
                </p>

            </div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.8/dist/umd/popper.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.min.js"></script>
<script src="assets/js/app.js"></script>
</body>
</html>
