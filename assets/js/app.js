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
                    // Redirigir al dashboard
                    window.location.href = resp.redirect || 'dashboard.php';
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

});
