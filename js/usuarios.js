function inicializarTabla() {

    if ($.fn.DataTable.isDataTable('#tablaDinamica')) {
        $('#tablaDinamica').DataTable().destroy();
    }

    $('#tablaDinamica thead tr.filters').remove();

    let usarFiltros = window.innerWidth > 1400;

    if (usarFiltros) {
        $('#tablaDinamica thead tr:first').clone(false).addClass('filters').appendTo('#tablaDinamica thead');
    }

    $('#tablaDinamica').DataTable({
        destroy: true,
        responsive: true,
        dom: 'Bfrtip',
        buttons: [
            {
                extend: 'copy',
                className: 'btn-estilo btn-copy'
            },
            {
                extend: 'csv',
                className: 'btn-estilo btn-csv'
            },
            {
                extend: 'excelHtml5',
                className: 'btn-estilo btn-excel'
            },
            {
                extend: 'pdfHtml5',
                className: 'btn-estilo btn-pdf'
            },
            {
                extend: 'print',
                className: 'btn-estilo btn-print'
            },
            {
                text: '🧹 Limpiar filtros',
                className: 'btn-estilo btn-clear btn-derecha',
                action: function (e, dt, node, config) {

                    // Limpiar búsqueda general
                    dt.search('');

                    // Limpiar filtros por columna
                    dt.columns().search('');

                    // Limpiar inputs y selects visibles
                    $('thead input, thead select').val('');

                    // Regresar orden por ID ascendente (primera columna)
                    dt.order([0, 'asc']);

                    // Redibujar tabla
                    dt.draw();

                    // Limpiar estado guardado
                    dt.state.clear();
                }
            }
        ],
        stateSave: true,
        language: {
            url: "//cdn.datatables.net/plug-ins/1.13.6/i18n/es-ES.json"
        },

        initComplete: function () {
            let api = this.api();

            // 1. Lógica de creación de filtros por columna (solo si usarFiltros es true)
            if (usarFiltros) {
                api.columns().every(function () {
                    let that = this;
                    let column = this;
                    let header = $('.filters th').eq(column.index());

                    if ($(column.header()).text().trim() !== "Acciones") {
                        $('<input type="text" class="form-control form-control-sm" placeholder="Filtrar" />')
                            .appendTo(header.empty())
                            .on('keyup change clear', function () {
                                if (that.search() !== this.value) {
                                    that.search(this.value).draw();
                                }
                            });
                    } else {
                        header.empty();
                    }
                });
            }

            // 2. Lógica de búsqueda automática por URL (FUERA del if anterior)
            const urlParams = new URLSearchParams(window.location.search);
            const busquedaInicial = urlParams.get('buscar');

            if (busquedaInicial) {
                // Ejecuta la búsqueda en toda la tabla
                api.search(busquedaInicial).draw();

                // Sincroniza el valor con el cuadro de búsqueda general de DataTables
                // Generalmente tiene la clase .dataTables_filter input
                $('.dataTables_filter input').val(busquedaInicial);
            }
        }
    });
}

let docenteSeleccionadoId = null;
let filaActual = null;
let huboCambiosEnProgramas = false;

$(document).ready(function () {

    // =========================
    // DATATABLE PRINCIPAL
    // =========================
    inicializarTabla();

    // =========================================================================
    // ENVÍO DEL FORMULARIO PARA AGREGAR USUARIO (AJAX)
    // =========================================================================
    $(document).on('submit', '#formAgregarUsuario', function(e) {
        e.preventDefault();

        $.ajax({
            url: 'controlador/agregar_usuario.php',
            type: 'POST',
            data: $(this).serialize(),
            dataType: 'json',
            success: function(response) {
                // Ocultar el modal de registro
                $('#modalAgregarUsuario').modal('hide');

                Swal.fire({
                    title: response.titulo,
                    text: response.mensaje,
                    icon: response.icon,
                    confirmButtonColor: '#3085d6',
                    confirmButtonText: 'Entendido'
                }).then(() => {
                    if (response.status === 'success') {
                        // Limpiar el formulario para un próximo uso
                        $('#formAgregarUsuario')[0].reset();
                        // ACTIVAR BANDERA: Evita que el aviso vuelva a salir en la recarga inmediata
                        sessionStorage.setItem('tabla_accion_ejecutada', 'true');
                        // Recargar la tabla para visualizar el nuevo registro
                        location.reload(); 
                    }
                });
            },
            error: function(xhr) {
                console.error("Error al registrar:", xhr.responseText);
                Swal.fire({
                    title: 'Error de comunicación',
                    text: 'Ocurrió un fallo en el servidor al intentar registrar el usuario.',
                    icon: 'error'
                });
            }
        });
    });

    // 1. Escuchar el clic y rellenar todos los campos en el modal
    $(document).on('click', '.btn-editar', function() {
        var id = $(this).data('id');
        var username = $(this).data('username');
        var first_name = $(this).data('first_name');
        var last_name = $(this).data('last_name');
        var email = $(this).data('email');

        // Mapear los datos al formulario del modal
        $('#editar_id').val(id);
        $('#editar_username').val(username);
        $('#editar_first_name').val(first_name);
        $('#editar_last_name').val(last_name);
        $('#editar_email').val(email);
        
        // Limpiamos el campo de contraseña por seguridad (siempre inicia vacío)
        $('#editar_password').val(''); 

        // Abrir modal
        $('#modalEditarUsuario').modal('show');
    });

    // 2. Procesar el envío asíncrono (AJAX)
    $(document).on('submit', '#formEditarUsuario', function(e) {
        e.preventDefault();

        $.ajax({
            url: 'controlador/editar_usuario.php',
            type: 'POST',
            data: $(this).serialize(),
            dataType: 'json',
            success: function(response) {
                $('#modalEditarUsuario').modal('hide');

                Swal.fire({
                    title: response.titulo,
                    text: response.mensaje,
                    icon: response.icon,
                    confirmButtonColor: '#3085d6',
                    confirmButtonText: 'Entendido'
                }).then(() => {
                    if (response.status === 'success') {
                        // ACTIVAR BANDERA: Evita que el aviso vuelva a salir en la recarga inmediata
                        sessionStorage.setItem('tabla_accion_ejecutada', 'true');
                        // Si el controlador nos manda una URL específica (como login.php), redirige ahí
                        window.location.href = response.redirigir; 
                    }
                });
            },
            error: function(xhr) {
                console.error("Error al actualizar:", xhr.responseText);
                Swal.fire({
                    title: 'Error de comunicación',
                    text: 'Ocurrió un fallo en el servidor al intentar actualizar el usuario.',
                    icon: 'error'
                });
            }
        });
    });

    // Capturar el clic en el botón de eliminar de la tabla de usuarios
    $(document).on('click', '.btn-eliminar', function(e) {
        e.preventDefault();
        
        var usuarioId = $(this).data('id'); 

        Swal.fire({
            title: '¿Está seguro de eliminar este usuario?',
            text: "¡Esta acción no se puede deshacer!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Sí, eliminar',
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (result.isConfirmed) {
                // Enviamos la petición asíncrona
                $.ajax({
                    url: 'controlador/eliminar_usuario.php',
                    type: 'GET',
                    data: { id: usuarioId },
                    dataType: 'json', // Le dice a jQuery que procese la respuesta como JSON puro
                    success: function(response) {
                        // Desplegamos el SweetAlert usando los parámetros que mandó el PHP
                        Swal.fire({
                            title: response.titulo,
                            text: response.mensaje,
                            icon: response.icon,
                            confirmButtonColor: '#3085d6',
                            confirmButtonText: 'Entendido'
                        }).then(() => {
                            // Evaluamos la redirección que decidió el backend
                            if (response.redireccionar === 'login') {
                                window.location.href = 'login.php';
                            } else if (response.status === 'success') {
                                // ACTIVAR BANDERA: Evita que el aviso vuelva a salir en la recarga inmediata
                                sessionStorage.setItem('tabla_accion_ejecutada', 'true');
                                // Si se eliminó a un tercero de forma exitosa, refrescamos la tabla
                                location.reload(); 
                            }
                        });
                    },
                    error: function(xhr, status, error) {
                        console.error("Detalle del fallo AJAX:", xhr.responseText); // Para ver errores de PHP en consola (F12)
                        Swal.fire({
                            title: 'Error de comunicación',
                            text: 'Ocurrió un fallo al procesar la respuesta del servidor.',
                            icon: 'error',
                            confirmButtonText: 'Cerrar'
                        });
                    }
                });
            }
        });
    });

    // =========================
    // CONFIGURACIÓN SELECT2
    // =========================
    $('#selectPrograma').select2({
        theme: 'bootstrap-5',
        placeholder: 'Seleccione un programa...',
        allowClear: true,
        width: '100%',
        dropdownParent: $('#modalProgramas'), 
        minimumResultsForSearch: 0, // FORZA a que el buscador aparezca aunque haya pocos registros
        language: {
            noResults: function() { return "No se encontraron resultados"; },
            searching: function() { return "Buscando..."; }
        }
    });

    // =====================================================
    // RECARGA AL CERRAR EL MODAL PRINCIPAL DE PROGRAMAS
    // =====================================================
    const modalProgramas = document.getElementById('modalProgramas');

    modalProgramas.addEventListener('hidden.bs.modal', function () {
        console.log("modal cerrado");
        console.log("bandera:", huboCambiosEnProgramas);

        if (huboCambiosEnProgramas) {
            setTimeout(() => {
                Swal.fire({
                    title: '¡Cambios guardados!',
                    text: 'La tabla principal se actualizará',
                    icon: 'success',
                    confirmButtonText: 'OK'
                }).then(() => {
                    huboCambiosEnProgramas = false;
                    location.reload();
                });
            }, 300);
        }
    });

}); 

// =========================
// FUNCIONES AUXILIARES (FUERA DEL READY)
// =========================

function toggleInterfazDocencia(activo) {
    $('#selectPrograma, #inputHoras, #btnAgregar').prop('disabled', !activo);
    $('#tablaProgramas').css('opacity', activo ? '1' : '0.5');
}

function actualizarSelectProgramas() {
    // 1. Habilitamos todos primero
    $('#selectPrograma option').prop('disabled', false);

    // 2. Deshabilitamos los que ya están en la tabla de la interfaz
    $('#tablaProgramas tbody tr').each(function () {
        let nombreEnTabla = $(this).find('td').eq(0).text().trim();
        $('#selectPrograma option').filter(function () {
            return $(this).text().trim() === nombreEnTabla;
        }).prop('disabled', true);
    });

    // 3. Refrescar Select2
    $('#selectPrograma').val(null).trigger('change');
}

function toggleFieldsCheckbox(checkboxId, fieldIds) {
    let checked = $('#' + checkboxId).is(':checked');
    fieldIds.forEach(function (id) {
        $('#' + id).prop('disabled', !checked);
    });
}

document.addEventListener('DOMContentLoaded', function () {
    // =========================================================================
    // CONTROL DEL SWEETALERT INFORMATIVO GENERAL
    // =========================================================================
    // Revisamos si la recarga actual fue provocada por Agregar, Editar o Eliminar
    let vieneDeAccion = sessionStorage.getItem('tabla_accion_ejecutada');

    if (vieneDeAccion === 'true') {
        // Si viene de una acción, consumimos la bandera (la borramos) para la próxima visita
        sessionStorage.removeItem('tabla_accion_ejecutada');
    } else {
        // Si entró de manera limpia a usuarios.php, mostramos el SweetAlert siempre
        Swal.fire({
            title: 'Información de Accesos',
            html: `Los usuarios que pertenezcan a las áreas: 
                   <br><br>
                   <strong>Académico + 'B', 'CTyM', 'CyE', 'IyA', 'MyF', 'Q', 'DES'</strong> 
                   <br><br>
                   Visualizarán la información de acuerdo a su respectiva área asignada. 
                   <br><br>
                   <i>Cualquier otro caso tendrá privilegios de Administrador general.</i>`,
            icon: 'info',
            confirmButtonColor: '#3085d6',
            confirmButtonText: 'Entendido',
            allowOutsideClick: false
        });
    }
    
    const modalProgramas = document.getElementById('modalProgramas');

    modalProgramas.addEventListener('hidden.bs.modal', function () {
        console.log("modal cerrado");
        console.log("bandera:", huboCambiosEnProgramas);

        if (huboCambiosEnProgramas) {
            setTimeout(() => {
                Swal.fire({
                    title: '¡Cambios guardados!',
                    icon: 'success'
                }).then(() => {
                    huboCambiosEnProgramas = false;
                    location.reload();
                });
            }, 300);
        }
    });

    // --- NUEVA LÓGICA DE BÚSQUEDA AUTOMÁTICA ---
    const urlParams = new URLSearchParams(window.location.search);
    const busquedaInicial = urlParams.get('buscar');

    if (busquedaInicial) {
        const inputBusqueda = document.getElementById('input_busqueda_general');
        
        if (inputBusqueda) {
            // Escribimos el nombre en el cuadro de texto para que el usuario lo vea
            inputBusqueda.value = busquedaInicial;
            
            // Usamos la API de DataTable para filtrar y refrescar la tabla
            // Nota: Asegúrate que '#tablaDinamica' sea el ID real de tu tabla
            const table = $('#tablaDinamica').DataTable();
            table.search(busquedaInicial).draw();
        }
    }
});