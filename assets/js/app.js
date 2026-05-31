/**
 * =============================================================================
 * Sistema de Login - Validación RUT y AJAX
 * Dependencias: jQuery 3.x
 * =============================================================================
 */

$(function () {

    var $form = $('#login-form');
    var $rut  = $('#rut');
    var $pass = $('#password');
    var $btn  = $('#btn-login');
    var $err  = $('#login-error');
    var $feed = $('#rut-feedback');

    // --- Auto-formato RUT mientras escribe ---
    $rut.on('input', function () {
        var val = $(this).val();

        // Eliminar todo excepto dígitos y K
        val = val.replace(/[^0-9kK]/g, '');
        val = val.toUpperCase();

        if (val.length > 9) {
            val = val.slice(0, 9);
        }

        // Formatear: XX.XXX.XXX-Y
        if (val.length > 1) {
            var cuerpo = val.slice(0, -1);
            var dv     = val.slice(-1);

            // Agregar puntos al cuerpo
            cuerpo = cuerpo.replace(/\B(?=(\d{3})+(?!\d))/g, '.');

            val = cuerpo + '-' + dv;
        }

        $(this).val(val);
        limpiarValidacion();
    });

    // --- Validación de RUT al perder foco ---
    $rut.on('blur', function () {
        validarRUT($(this).val(), true);
    });

    // --- Submit del formulario via AJAX ---
    $form.on('submit', function (e) {
        e.preventDefault();

        // Ocultar error anterior
        $err.addClass('d-none').text('');

        // Validar RUT
        var rut = $rut.val().trim();
        if (!validarRUT(rut, true)) {
            $rut.focus();
            return;
        }

        // Validar contraseña
        var pass = $pass.val().trim();
        if (pass === '') {
            mostrarError('Ingrese su contraseña.');
            $pass.focus();
            return;
        }

        // Deshabilitar botón y mostrar estado
        $btn.prop('disabled', true).html(
            '<span class="spinner-border spinner-border-sm me-2"></span>Ingresando...'
        );

        // AJAX
        $.ajax({
            url: 'auth.php',
            method: 'POST',
            dataType: 'json',
            data: {
                rut: rut,
                password: pass
            },
            success: function (resp) {
                if (resp.ok) {
                    Swal.fire({
                        icon: 'success',
                        title: '¡Bienvenido!',
                        text: 'Inicio de sesión exitoso.',
                        timer: 1500,
                        timerProgressBar: true,
                        showConfirmButton: false,
                        allowOutsideClick: false
                    }).then(function () {
                        window.location.href = resp.redirect || 'dashboard.php';
                    });
                } else {
                    mostrarError(resp.msg || 'Error al iniciar sesión.');
                    $btn.prop('disabled', false).html(
                        '<i class="bi bi-box-arrow-in-right me-2"></i>Ingresar'
                    );
                }
            },
            error: function () {
                mostrarError('Error de conexión. Intente nuevamente.');
                $btn.prop('disabled', false).html(
                    '<i class="bi bi-box-arrow-in-right me-2"></i>Ingresar'
                );
            }
        });
    });

    // =========================================================================
    // FUNCIÓN: limpiarValidacion()
    // Limpia estados visuales mientras el usuario escribe.
    // =========================================================================
    function limpiarValidacion() {
        $rut.removeClass('is-valid is-invalid');
        $feed.text('');
    }

    // =========================================================================
    // FUNCIÓN: validarRUT(str, mostrarFeedback) -> bool
    // Valida formato y dígito verificador de RUT chileno.
    // Acepta formatos: 12345678-9, 12.345.678-9, 12345678K, etc.
    // mostrarFeedback: true → aplica clases is-valid/is-invalid
    // =========================================================================
    function validarRUT(rut, mostrarFeedback) {
        if (!rut || rut.trim() === '') {
            if (mostrarFeedback) {
                limpiarValidacion();
            }
            return false;
        }

        // Limpiar
        rut = rut.replace(/[.\s]/g, '');
        var partes = rut.split('-');
        var cuerpo, dv;

        if (partes.length === 2) {
            cuerpo = partes[0];
            dv     = partes[1].toUpperCase();
        } else {
            // Sin guión: último char es dígito verificador
            cuerpo = rut.slice(0, -1);
            dv     = rut.slice(-1).toUpperCase();
        }

        // Validar que el cuerpo sean solo números
        if (!/^\d+$/.test(cuerpo)) {
            if (mostrarFeedback) {
                $feed.text('Formato de RUT inválido.');
                $rut.addClass('is-invalid');
            }
            return false;
        }

        if (cuerpo.length < 1 || cuerpo.length > 8) {
            if (mostrarFeedback) {
                $feed.text('RUT debe tener entre 7 y 8 dígitos.');
                $rut.addClass('is-invalid');
            }
            return false;
        }

        // Calcular dígito verificador
        var suma = 0;
        var multiplicador = 2;

        for (var i = cuerpo.length - 1; i >= 0; i--) {
            suma += parseInt(cuerpo.charAt(i), 10) * multiplicador;
            multiplicador = multiplicador === 7 ? 2 : multiplicador + 1;
        }

        var resto = suma % 11;
        var dvCalculado = 11 - resto;

        if (dvCalculado === 11) {
            dvCalculado = '0';
        } else if (dvCalculado === 10) {
            dvCalculado = 'K';
        } else {
            dvCalculado = dvCalculado.toString();
        }

        if (dv !== dvCalculado) {
            if (mostrarFeedback) {
                $feed.text('RUT inválido: dígito verificador incorrecto.');
                $rut.addClass('is-invalid');
            }
            return false;
        }

        // Válido
        if (mostrarFeedback) {
            $rut.removeClass('is-invalid').addClass('is-valid');
            $feed.text('');
        }
        return true;
    }

    // =========================================================================
    // FUNCIÓN: mostrarError(msg)
    // =========================================================================
    function mostrarError(msg) {
        $err.removeClass('d-none').text(msg);
    }

    // =========================================================================
    // Cambio de Contraseña - Modal
    // =========================================================================
    var modalCP = new bootstrap.Modal('#modal-cambiar-password');
    var $modalCP = $('#modal-cambiar-password');
    var $formCP  = $('#form-cambiar-password');
    var $cpRut   = $('#cp-rut');
    var $cpPassActual = $('#cp-password-actual');
    var $cpPassNueva  = $('#cp-password-nueva');
    var $cpPassConfirm = $('#cp-password-confirmar');
    var $cpBtn   = $('#btn-cambiar-password');
    var $cpRutFeed   = $('#cp-rut-feedback');
    var $cpNuevaFeed = $('#cp-nueva-feedback');
    var $cpConfFeed  = $('#cp-confirmar-feedback');

    // Abrir modal al hacer clic en el link
    $('#link-cambiar-password').on('click', function (e) {
        e.preventDefault();
        $formCP[0].reset();
        $cpRut.removeClass('is-valid is-invalid');
        $cpRutFeed.text('');
        $cpNuevaFeed.text('');
        $cpConfFeed.text('');
        $cpPassNueva.removeClass('is-valid is-invalid');
        $cpPassConfirm.removeClass('is-valid is-invalid');
        modalCP.show();
        setTimeout(function () { $cpRut.focus(); }, 500);
    });

    // Auto-formato RUT en el modal
    $cpRut.on('input', function () {
        var val = $(this).val();
        val = val.replace(/[^0-9kK]/g, '').toUpperCase();
        if (val.length > 9) val = val.slice(0, 9);
        if (val.length > 1) {
            var cuerpo = val.slice(0, -1);
            var dv = val.slice(-1);
            cuerpo = cuerpo.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
            val = cuerpo + '-' + dv;
        }
        $(this).val(val);
        $(this).removeClass('is-valid is-invalid');
        $cpRutFeed.text('');
    });

    // Validar RUT al perder foco en el modal
    $cpRut.on('blur', function () {
        validarRUTModal($(this).val(), true);
    });

    // Validar nueva contraseña en tiempo real
    $cpPassNueva.on('input', function () {
        validarPasswordModal($(this).val(), true);
        validarConfirmacion();
    });

    $cpPassConfirm.on('input', function () {
        validarConfirmacion();
    });

    // Submit del formulario
    $formCP.on('submit', function (e) {
        e.preventDefault();

        var rut = $cpRut.val().trim();
        var passActual = $cpPassActual.val().trim();
        var passNueva  = $cpPassNueva.val();
        var passConf   = $cpPassConfirm.val();

        // Validar RUT
        if (!validarRUTModal(rut, true)) {
            $cpRut.focus();
            return;
        }

        // Validar contraseña actual
        if (passActual === '') {
            mostrarErrorCP('Ingrese su contraseña actual.');
            $cpPassActual.focus();
            return;
        }

        // Validar nueva contraseña
        if (!validarPasswordModal(passNueva, true)) {
            $cpPassNueva.focus();
            return;
        }

        // Validar confirmación
        if (passConf === '') {
            $cpConfFeed.text('Confirme la nueva contraseña.');
            $cpPassConfirm.addClass('is-invalid');
            $cpPassConfirm.focus();
            return;
        }
        if (passNueva !== passConf) {
            $cpConfFeed.text('Las contraseñas no coinciden.');
            $cpPassConfirm.addClass('is-invalid');
            $cpPassConfirm.focus();
            return;
        }
        $cpPassConfirm.removeClass('is-invalid').addClass('is-valid');

        // Deshabilitar botón
        $cpBtn.prop('disabled', true).html(
            '<span class="spinner-border spinner-border-sm me-2"></span>Procesando...'
        );

        $.ajax({
            url: 'cambiar_password.php',
            method: 'POST',
            dataType: 'json',
            data: {
                rut: rut,
                password_actual: passActual,
                password_nueva: passNueva
            },
            success: function (resp) {
                if (resp.success) {
                    modalCP.hide();
                    Swal.fire({
                        icon: 'success',
                        title: 'Contraseña actualizada',
                        text: resp.message,
                        timer: 2000,
                        timerProgressBar: true,
                        showConfirmButton: false
                    });
                } else {
                    mostrarErrorCP(resp.message);
                }
            },
            error: function (xhr) {
                var msg = 'Error de conexión. Intente nuevamente.';
                try {
                    var r = JSON.parse(xhr.responseText);
                    if (r.message) msg = r.message;
                } catch (e) {}
                mostrarErrorCP(msg);
            },
            complete: function () {
                $cpBtn.prop('disabled', false).html(
                    '<i class="bi bi-check-lg me-1"></i>Cambiar Contraseña'
                );
            }
        });
    });

    // =========================================================================
    // FUNCIÓN: validarRUTModal(str, mostrarFeedback) -> bool
    // =========================================================================
    function validarRUTModal(rut, mostrarFeedback) {
        if (!rut || rut.trim() === '') {
            if (mostrarFeedback) {
                $cpRut.removeClass('is-valid is-invalid');
                $cpRutFeed.text('');
            }
            return false;
        }
        rut = rut.replace(/[.\s]/g, '');
        var partes = rut.split('-');
        var cuerpo, dv;
        if (partes.length === 2) {
            cuerpo = partes[0];
            dv = partes[1].toUpperCase();
        } else {
            cuerpo = rut.slice(0, -1);
            dv = rut.slice(-1).toUpperCase();
        }
        if (!/^\d+$/.test(cuerpo)) {
            if (mostrarFeedback) {
                $cpRutFeed.text('Formato de RUT inválido.');
                $cpRut.addClass('is-invalid');
            }
            return false;
        }
        if (cuerpo.length < 1 || cuerpo.length > 8) {
            if (mostrarFeedback) {
                $cpRutFeed.text('RUT debe tener entre 7 y 8 dígitos.');
                $cpRut.addClass('is-invalid');
            }
            return false;
        }
        var suma = 0;
        var multiplicador = 2;
        for (var i = cuerpo.length - 1; i >= 0; i--) {
            suma += parseInt(cuerpo.charAt(i), 10) * multiplicador;
            multiplicador = multiplicador === 7 ? 2 : multiplicador + 1;
        }
        var resto = suma % 11;
        var dvCalculado = 11 - resto;
        if (dvCalculado === 11) dvCalculado = '0';
        else if (dvCalculado === 10) dvCalculado = 'K';
        else dvCalculado = dvCalculado.toString();
        if (dv !== dvCalculado) {
            if (mostrarFeedback) {
                $cpRutFeed.text('RUT inválido: dígito verificador incorrecto.');
                $cpRut.addClass('is-invalid');
            }
            return false;
        }
        if (mostrarFeedback) {
            $cpRut.removeClass('is-invalid').addClass('is-valid');
            $cpRutFeed.text('');
        }
        return true;
    }

    // =========================================================================
    // FUNCIÓN: validarPasswordModal(pass, mostrarFeedback) -> bool
    // =========================================================================
    function validarPasswordModal(pass, mostrarFeedback) {
        if (pass === '') {
            if (mostrarFeedback) {
                $cpPassNueva.removeClass('is-valid is-invalid');
                $cpNuevaFeed.text('');
            }
            return false;
        }
        var errores = [];
        if (pass.length < 8) errores.push('mín. 8 caracteres');
        if (!/[A-Z]/.test(pass)) errores.push('una mayúscula');
        if (!/[a-z]/.test(pass)) errores.push('una minúscula');
        if (!/[0-9]/.test(pass)) errores.push('un número');
        if (!/[^A-Za-z0-9]/.test(pass)) errores.push('un carácter especial');
        if (errores.length > 0) {
            if (mostrarFeedback) {
                $cpNuevaFeed.text('Debe tener: ' + errores.join(', ') + '.');
                $cpPassNueva.addClass('is-invalid');
            }
            return false;
        }
        if (mostrarFeedback) {
            $cpPassNueva.removeClass('is-invalid').addClass('is-valid');
            $cpNuevaFeed.text('');
        }
        return true;
    }

    // =========================================================================
    // FUNCIÓN: validarConfirmacion()
    // =========================================================================
    function validarConfirmacion() {
        var n = $cpPassNueva.val();
        var c = $cpPassConfirm.val();
        if (c === '') {
            $cpPassConfirm.removeClass('is-valid is-invalid');
            $cpConfFeed.text('');
            return;
        }
        if (n === c) {
            $cpPassConfirm.removeClass('is-invalid').addClass('is-valid');
            $cpConfFeed.text('');
        } else {
            $cpPassConfirm.removeClass('is-valid').addClass('is-invalid');
            $cpConfFeed.text('Las contraseñas no coinciden.');
        }
    }

    // =========================================================================
    // FUNCIÓN: mostrarErrorCP(msg)
    // =========================================================================
    function mostrarErrorCP(msg) {
        // Reutilizar el mismo estilo de error del login pero en el modal
        Swal.fire({
            icon: 'error',
            title: 'Error',
            text: msg,
            timer: 3000,
            timerProgressBar: true,
            showConfirmButton: false
        });
    }

});
