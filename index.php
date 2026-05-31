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

                        <form id="login-form">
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

                            <div class="text-center mt-3">
                                <a href="#" id="link-cambiar-password" class="text-decoration-none small">
                                    <i class="bi bi-key me-1"></i>Cambio de Contraseña
                                </a>
                            </div>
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

<!-- Modal Cambio de Contraseña -->
<div class="modal fade" id="modal-cambiar-password" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="bi bi-key me-2"></i>Cambio de Contraseña
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="form-cambiar-password" autocomplete="off" novalidate>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="cp-rut" class="form-label">RUT <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-person-badge"></i></span>
                            <input type="text" id="cp-rut" name="rut" class="form-control"
                                   placeholder="12.345.678-9" required maxlength="12">
                        </div>
                        <div id="cp-rut-feedback" class="invalid-feedback"></div>
                    </div>
                    <div class="mb-3">
                        <label for="cp-password-actual" class="form-label">Contraseña Actual <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-lock"></i></span>
                            <input type="password" id="cp-password-actual" name="password_actual"
                                   class="form-control" placeholder="Ingrese su contraseña actual" required>
                        </div>
                    </div>
                    <hr class="my-4">
                    <div class="mb-3">
                        <label for="cp-password-nueva" class="form-label">Nueva Contraseña <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-lock-fill"></i></span>
                            <input type="password" id="cp-password-nueva" name="password_nueva"
                                   class="form-control" placeholder="Mín. 8 caracteres" required maxlength="100">
                        </div>
                        <div id="cp-nueva-feedback" class="invalid-feedback"></div>
                        <small class="text-muted">
                            Debe tener: mayúscula, minúscula, número y carácter especial.
                        </small>
                    </div>
                    <div class="mb-3">
                        <label for="cp-password-confirmar" class="form-label">Confirmar Nueva Contraseña <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-lock-fill"></i></span>
                            <input type="password" id="cp-password-confirmar" name="password_confirmar"
                                   class="form-control" placeholder="Repita la nueva contraseña" required maxlength="100">
                        </div>
                        <div id="cp-confirmar-feedback" class="invalid-feedback"></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary" id="btn-cambiar-password">
                        <i class="bi bi-check-lg me-1"></i>Cambiar Contraseña
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.8/dist/umd/popper.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.min.js"></script>
<script src="assets/js/app.js"></script>
</body>
</html>
