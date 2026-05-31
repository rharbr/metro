/**
 * Mantenedor de Usuarios - AJAX y validaciones
 * Dependencias: jQuery 3.x, SweetAlert2, Bootstrap 5
 */

var Usuarios = (function ($) {

    var state = {
        page: 1,
        search: '',
        sort: 'id',
        order: 'ASC',
        perPage: 10
    };

    var modal = null;

    $(function () {
        modal = new bootstrap.Modal('#modal-usuario');

        $('#modal-usuario').on('hide.bs.modal', function () {
            if (document.activeElement && $(document.activeElement).closest('#modal-usuario').length) {
                document.activeElement.blur();
            }
        });

        cargarUsuarios();

        $('#search-btn').on('click', function () {
            state.search = $('#search-input').val().trim();
            state.page = 1;
            cargarUsuarios();
        });

        $('#search-input').on('keydown', function (e) {
            if (e.key === 'Enter') {
                $('#search-btn').trigger('click');
            }
        });

        $('#clear-btn').on('click', function () {
            $('#search-input').val('');
            state.search = '';
            state.page = 1;
            cargarUsuarios();
        });

        $(document).on('click', '[data-sort]', function () {
            var col = $(this).data('sort');
            if (state.sort === col) {
                state.order = state.order === 'ASC' ? 'DESC' : 'ASC';
            } else {
                state.sort = col;
                state.order = 'ASC';
            }
            cargarUsuarios();
        });

        $('#btn-nuevo').on('click', function () {
            abrirModal('crear');
        });

        $('#form-usuario').on('submit', function (e) {
            e.preventDefault();
            guardarUsuario();
        });

        $('#usuario-rut').on('input', function () {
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
            limpiarFeedback('rut');
        });

        $('#usuario-rut').on('blur', function () {
            validarRUT($(this).val(), 'rut');
        });

        $('#usuario-email').on('input', function () {
            limpiarFeedback('email');
        });

        $('#usuario-nombres').on('input', function () {
            limpiarFeedback('nombres');
        });

        $('#usuario-password').on('input', function () {
            limpiarFeedback('password');
        });

        $(document).on('click', '.page-link', function () {
            var p = parseInt($(this).data('page'), 10);
            if (p > 0 && p !== state.page) {
                state.page = p;
                cargarUsuarios();
            }
        });
    });

    /**
     * Carga la tabla de usuarios via AJAX.
     */
    function cargarUsuarios() {
        mostrarSpinner(true);

        $.ajax({
            url: 'obtener_usuarios.php',
            type: 'GET',
            dataType: 'json',
            data: {
                page: state.page,
                per_page: state.perPage,
                search: state.search,
                sort: state.sort,
                order: state.order
            },
            success: function (resp) {
                if (resp.success) {
                    renderizarTabla(resp);
                    renderizarPaginacion(resp);
                    actualizarInfoTotal(resp);
                } else {
                    mostrarError(resp.message || 'Error al cargar usuarios.');
                }
            },
            error: function () {
                mostrarError('Error de conexión al cargar usuarios.');
            },
            complete: function () {
                mostrarSpinner(false);
            }
        });
    }

    /**
     * Renderiza las filas de la tabla.
     */
    function renderizarTabla(resp) {
        var $tbody = $('#tabla-body');
        var data = resp.data || [];
        var inicio = (resp.page - 1) * resp.per_page + 1;
        var usuarioActual = resp.current_user || 0;

        if (data.length === 0) {
            $tbody.html('<tr><td colspan="7" class="text-center text-muted py-4"><i class="bi bi-inbox me-2"></i>No se encontraron usuarios.</td></tr>');
            return;
        }

        var html = '';
        $.each(data, function (i, u) {
            var num = inicio + i;
            var estadoHtml = u.activo
                ? '<span class="badge text-bg-success"><i class="bi bi-check-circle me-1"></i>Activo</span>'
                : '<span class="badge text-bg-danger"><i class="bi bi-x-circle me-1"></i>Inactivo</span>';

            var ultimoLogin = u.ultimo_login
                ? u.ultimo_login
                : '<span class="text-muted">—</span>';

            var email = u.email
                ? '<span title="' + $('<span>').text(u.email).html() + '">' + $('<span>').text(u.email).html() + '</span>'
                : '<span class="text-muted">—</span>';

            var btnEstado = u.id === usuarioActual
                ? ''
                : (u.activo
                    ? '<button class="btn btn-warning btn-sm btn-estado" data-id="' + u.id + '" title="Desactivar"><i class="bi bi-pause-circle"></i></button> '
                    : '<button class="btn btn-success btn-sm btn-estado" data-id="' + u.id + '" title="Activar"><i class="bi bi-play-circle"></i></button> ');

            html += '<tr>' +
                '<td>' + num + '</td>' +
                '<td class="text-nowrap">' + $('<span>').text(u.rut).html() + '</td>' +
                '<td>' + $('<span>').text(u.nombres).html() + '</td>' +
                '<td>' + email + '</td>' +
                '<td class="text-nowrap small">' + ultimoLogin + '</td>' +
                '<td>' + estadoHtml + '</td>' +
                '<td class="text-nowrap">' +
                    '<button class="btn btn-info btn-sm btn-editar" data-id="' + u.id + '" title="Editar"><i class="bi bi-pencil"></i></button> ' +
                    btnEstado +
                    '<button class="btn btn-danger btn-sm btn-eliminar" data-id="' + u.id + '" title="Eliminar"><i class="bi bi-trash"></i></button> ' +
                '</td>' +
                '</tr>';
        });

        $tbody.html(html);
    }

    /**
     * Renderiza los controles de paginación.
     */
    function renderizarPaginacion(resp) {
        var $ul = $('#pagination');
        var totalPages = resp.total_pages || 1;
        var current = resp.page || 1;

        if (totalPages <= 1) {
            $ul.empty();
            return;
        }

        var html = '';

        html += '<li class="page-item' + (current <= 1 ? ' disabled' : '') + '">' +
            '<a class="page-link" href="#" data-page="' + (current - 1) + '">&laquo;</a></li>';

        var inicio = Math.max(1, current - 2);
        var fin = Math.min(totalPages, current + 2);

        if (inicio > 1) {
            html += '<li class="page-item"><a class="page-link" href="#" data-page="1">1</a></li>';
            if (inicio > 2) {
                html += '<li class="page-item disabled"><span class="page-link">...</span></li>';
            }
        }

        for (var i = inicio; i <= fin; i++) {
            html += '<li class="page-item' + (i === current ? ' active' : '') + '">' +
                '<a class="page-link" href="#" data-page="' + i + '">' + i + '</a></li>';
        }

        if (fin < totalPages) {
            if (fin < totalPages - 1) {
                html += '<li class="page-item disabled"><span class="page-link">...</span></li>';
            }
            html += '<li class="page-item"><a class="page-link" href="#" data-page="' + totalPages + '">' + totalPages + '</a></li>';
        }

        html += '<li class="page-item' + (current >= totalPages ? ' disabled' : '') + '">' +
            '<a class="page-link" href="#" data-page="' + (current + 1) + '">&raquo;</a></li>';

        $ul.html(html);
    }

    /**
     * Actualiza el texto informativo del total de registros.
     */
    function actualizarInfoTotal(resp) {
        var total = resp.total || 0;
        var desde = total > 0 ? (resp.page - 1) * resp.per_page + 1 : 0;
        var hasta = Math.min(resp.page * resp.per_page, total);
        $('#info-total').text('Mostrando ' + desde + ' - ' + hasta + ' de ' + total + ' registros');
    }

    /**
     * Muestra/oculta el spinner de carga en la tabla.
     */
    function mostrarSpinner(visible) {
        $('#table-loading').toggleClass('d-none', !visible);
    }

    /**
     * Abre el modal en modo creación o edición.
     */
    function abrirModal(accion, id) {
        limpiarFormulario();

        if (accion === 'crear') {
            $('#modal-title').text('Nuevo Usuario');
            $('#usuario-id').val('0');
            $('#password-label').html('Contraseña <span class="text-danger">*</span>');
            $('#usuario-password').prop('required', true);
            $('#password-helper').show();
            modal.show();
            return;
        }

        $.ajax({
            url: 'obtener_usuario.php',
            type: 'GET',
            dataType: 'json',
            data: { id: id },
            beforeSend: function () {
                $('#btn-nuevo').prop('disabled', true);
            },
            success: function (resp) {
                if (resp.success && resp.data) {
                    var u = resp.data;
                    $('#modal-title').text('Editar Usuario');
                    $('#usuario-id').val(u.id);
                    $('#usuario-rut').val(u.rut);
                    $('#usuario-nombres').val(u.nombres);
                    $('#usuario-email').val(u.email);
                    $('#password-label').html('Contraseña <small class="text-muted">(dejar vacío para no cambiar)</small>');
                    $('#usuario-password').prop('required', false);
                    $('#password-helper').hide();
                    modal.show();
                } else {
                    mostrarError(resp.message || 'Error al obtener datos del usuario.');
                }
            },
            error: function () {
                mostrarError('Error de conexión al obtener usuario.');
            },
            complete: function () {
                $('#btn-nuevo').prop('disabled', false);
            }
        });
    }

    /**
     * Guarda o actualiza un usuario via AJAX.
     */
    function guardarUsuario() {
        if (!validarFormulario()) return;

        var id = $('#usuario-id').val();
        var url = id === '0' ? 'guardar_usuario.php' : 'actualizar_usuario.php';
        var datos = {
            id: id,
            rut: $('#usuario-rut').val().trim(),
            nombres: $('#usuario-nombres').val().trim(),
            email: $('#usuario-email').val().trim(),
            password: $('#usuario-password').val()
        };

        var $btn = $('#btn-guardar');
        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Guardando...');

        $.ajax({
            url: url,
            type: 'POST',
            dataType: 'json',
            data: datos,
            success: function (resp) {
                if (resp.success) {
                    modal.hide();
                    mostrarExito(resp.message || 'Operación exitosa.');
                    cargarUsuarios();
                } else {
                    mostrarError(resp.message || 'Error al guardar.');
                }
            },
            error: function (xhr) {
                var msg = 'Error de conexión.';
                try {
                    var r = JSON.parse(xhr.responseText);
                    if (r.message) msg = r.message;
                } catch (e) {}
                mostrarError(msg);
            },
            complete: function () {
                $btn.prop('disabled', false).html('<i class="bi bi-floppy me-1"></i>Guardar');
            }
        });
    }

    /**
     * Elimina un usuario con confirmación.
     */
    function eliminarUsuario(id) {
        Swal.fire({
            title: '¿Eliminar usuario?',
            text: 'Esta acción no se puede deshacer.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Sí, eliminar',
            cancelButtonText: 'Cancelar'
        }).then(function (result) {
            if (!result.isConfirmed) return;

            $.ajax({
                url: 'eliminar_usuario.php',
                type: 'POST',
                dataType: 'json',
                data: { id: id },
                success: function (resp) {
                    if (resp.success) {
                        mostrarExito(resp.message || 'Usuario eliminado.');
                        cargarUsuarios();
                    } else {
                        mostrarError(resp.message || 'Error al eliminar.');
                    }
                },
                error: function (xhr) {
                    var msg = 'Error de conexión.';
                    try {
                        var r = JSON.parse(xhr.responseText);
                        if (r.message) msg = r.message;
                    } catch (e) {}
                    mostrarError(msg);
                }
            });
        });
    }

    /**
     * Cambia el estado activo/inactivo de un usuario.
     */
    function cambiarEstado(id) {
        $.ajax({
            url: 'cambiar_estado.php',
            type: 'POST',
            dataType: 'json',
            data: { id: id },
            success: function (resp) {
                if (resp.success) {
                    mostrarExito(resp.message || 'Estado actualizado.');
                    cargarUsuarios();
                } else {
                    mostrarError(resp.message || 'Error al cambiar estado.');
                }
            },
            error: function (xhr) {
                var msg = 'Error de conexión.';
                try {
                    var r = JSON.parse(xhr.responseText);
                    if (r.message) msg = r.message;
                } catch (e) {}
                mostrarError(msg);
            }
        });
    }

    /**
     * Delegación de eventos para botones de acción (edit, delete, toggle).
     */
    $(document).on('click', '.btn-editar', function () {
        var id = $(this).data('id');
        abrirModal('editar', id);
    });

    $(document).on('click', '.btn-eliminar', function () {
        var id = $(this).data('id');
        eliminarUsuario(id);
    });

    $(document).on('click', '.btn-estado', function () {
        var id = $(this).data('id');
        cambiarEstado(id);
    });

    // =========================================================================
    // VALIDACIONES
    // =========================================================================

    /**
     * Valida el formulario completo antes de enviar.
     */
    function validarFormulario() {
        var valido = true;

        var rut = $('#usuario-rut').val().trim();
        if (!validarRUT(rut, 'rut')) {
            valido = false;
        }

        var nombres = $('#usuario-nombres').val().trim();
        if (nombres === '') {
            mostrarFeedback('nombres', 'El nombre es obligatorio.');
            valido = false;
        } else if (nombres.length > 150) {
            mostrarFeedback('nombres', 'El nombre no debe exceder 150 caracteres.');
            valido = false;
        }

        var email = $('#usuario-email').val().trim();
        if (email === '') {
            mostrarFeedback('email', 'El correo es obligatorio.');
            valido = false;
        } else if (!validarEmail(email)) {
            mostrarFeedback('email', 'El correo electrónico no es válido.');
            valido = false;
        }

        var esCreacion = $('#usuario-id').val() === '0';
        var password = $('#usuario-password').val();
        if (esCreacion) {
            if (password === '') {
                mostrarFeedback('password', 'La contraseña es obligatoria.');
                valido = false;
            } else if (!validarPassword(password)) {
                mostrarFeedback('password', 'Debe tener: mayúscula, minúscula, número y carácter especial (mín. 8 caracteres).');
                valido = false;
            }
        } else if (password !== '' && !validarPassword(password)) {
            mostrarFeedback('password', 'Debe tener: mayúscula, minúscula, número y carácter especial (mín. 8 caracteres).');
            valido = false;
        }

        return valido;
    }

    /**
     * Valida RUT chileno (formato y dígito verificador).
     */
    function validarRUT(rut, campo) {
        if (!rut || rut.trim() === '') {
            mostrarFeedback(campo, 'El RUT es obligatorio.');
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
            mostrarFeedback(campo, 'Formato de RUT inválido.');
            return false;
        }

        if (cuerpo.length < 1 || cuerpo.length > 8) {
            mostrarFeedback(campo, 'RUT debe tener entre 7 y 8 dígitos.');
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
            mostrarFeedback(campo, 'RUT inválido: dígito verificador incorrecto.');
            return false;
        }

        limpiarFeedback(campo);
        $('#' + campoInput(campo)).addClass('is-valid');
        return true;
    }

    /**
     * Valida formato de correo electrónico.
     */
    function validarEmail(email) {
        var re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return re.test(email);
    }

    /**
     * Valida contraseña segura.
     */
    function validarPassword(password) {
        if (password.length < 8) return false;
        if (!/[A-Z]/.test(password)) return false;
        if (!/[a-z]/.test(password)) return false;
        if (!/[0-9]/.test(password)) return false;
        if (!/[^A-Za-z0-9]/.test(password)) return false;
        return true;
    }

    // =========================================================================
    // UTILIDADES
    // =========================================================================

    function campoInput(campo) {
        return 'usuario-' + campo;
    }

    function feedbackId(campo) {
        return campo + '-feedback';
    }

    function mostrarFeedback(campo, mensaje) {
        var $input = $('#' + campoInput(campo));
        var $feed = $('#' + feedbackId(campo));
        $input.addClass('is-invalid').removeClass('is-valid');
        $feed.text(mensaje);
    }

    function limpiarFeedback(campo) {
        var $input = $('#' + campoInput(campo));
        var $feed = $('#' + feedbackId(campo));
        $input.removeClass('is-invalid is-valid');
        $feed.text('');
    }

    function limpiarFormulario() {
        $('#form-usuario')[0].reset();
        $('#usuario-id').val('0');
        $('#form-usuario .is-invalid, #form-usuario .is-valid').removeClass('is-invalid is-valid');
        $('#form-usuario .invalid-feedback').text('');
    }

    function mostrarExito(mensaje) {
        Swal.fire({
            icon: 'success',
            title: 'Éxito',
            text: mensaje,
            timer: 2500,
            timerProgressBar: true,
            showConfirmButton: false,
            toast: true,
            position: 'top-end'
        });
    }

    function mostrarError(mensaje) {
        Swal.fire({
            icon: 'error',
            title: 'Error',
            text: mensaje,
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: 4000,
            timerProgressBar: true
        });
    }

    // Exponer función principal global
    window.cargarUsuarios = cargarUsuarios;

    return {
        cargarUsuarios: cargarUsuarios
    };

})(jQuery);
