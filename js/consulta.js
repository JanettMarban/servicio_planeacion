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
        order: [[1, 'asc']], // Ordena por la columna "Nombre" (índice 1) de forma alfabética ascendente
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

                    // Regresar orden alfabético por Nombre (columna 1)
                    dt.order([1, 'asc']);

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

    // =========================
    // MODAL EDITAR DOCENTE
    // =========================
    $(document).on('click', '.btn-editar', function (e) {
        e.preventDefault();

        let id = $(this).data('id');

        $.ajax({
            url: 'controlador/obtener_docente.php',
            type: 'POST',
            data: { id: id },
            dataType: 'json',
            success: function (data) {

                $('#edit_id').val(data.id);
                $('#edit_nombre').val(data.nombre);
                $('#edit_apellido_paterno').val(data.apellido_paterno);
                $('#edit_apellido_materno').val(data.apellido_materno);
                $('#edit_fecha_nacimiento').val(data.fecha_nacimiento);
                $('#edit_rfc').val(data.rfc);
                $('#edit_no_empleado').val(data.no_empleado);
                $('#edit_genero').val(data.genero);
                // ==========================================
                // CONTROL DE ASIGNACIÓN CON RESPALDO A "Ninguna"
                // ==========================================

                // 1. Área Académica
                // Comprobamos si el valor de la BD existe en las opciones del select
                if ($('#edit_area_Academica option[value="' + data.area_Academica + '"]').length > 0) {
                    $('#edit_area_Academica').val(data.area_Academica);
                } else {
                    // Si no coincide (ej. dice "biologia" pero el select solo tiene "B"), lo forzamos a "Ninguna"
                    $('#edit_area_Academica').val('Ninguna');
                }

                // 2. Cuerpo Académico
                if ($('#edit_cuerpo_academico option[value="' + data.cuerpo_academico + '"]').length > 0) {
                    $('#edit_cuerpo_academico').val(data.cuerpo_academico);
                } else {
                    $('#edit_cuerpo_academico').val('Ninguna');
                }

                // 3. Línea de Investigación (se regenera según el cuerpo y se marca la guardada)
                actualizarLineas(data.linea_investigacion);

                // 4. Grupo de Investigación
                if ($('#edit_grupo_investigacion option[value="' + data.grupo_investigacion + '"]').length > 0) {
                    $('#edit_grupo_investigacion').val(data.grupo_investigacion);
                } else {
                    $('#edit_grupo_investigacion').val('Ninguno');
                }
                $('#edit_grado').val(data.grado);
                $('#edit_puesto').val(data.puesto);
                $('#edit_fecha_ingreso').val(data.fecha_ingreso);

                let estadoValor = (data.estado == 1) ? 'Activo' : 'Inactivo';
                $('#edit_estado').val(estadoValor);

                $('#edit_prodep').prop('checked', data.prodep == 1);
                $('#edit_fecha_iniciopro').val(data.fecha_iniciopro);
                $('#edit_fecha_terminopro').val(data.fecha_terminopro);

                $('#edit_snii').prop('checked', data.snii == 1);
                $('#edit_catonivel').val(data.catonivel);
                $('#edit_fecha_iniciosnii').val(data.fecha_iniciosnii);
                $('#edit_fecha_terminosnii').val(data.fecha_terminosnii);

                $('#edit_prodep').trigger('change');
                $('#edit_snii').trigger('change');

                new bootstrap.Modal(document.getElementById('modalEditarGeneral')).show();
            }
        });
    });

    // =========================
    // GUARDAR DOCENTE
    // =========================
    $('form[action="controlador/editar_datosDocente.php"]').on('submit', function (e) {
        e.preventDefault();

        $.ajax({
            url: 'controlador/editar_datosDocente.php',
            type: 'POST',
            data: $(this).serialize(),
            success: function (response) {

                let res = JSON.parse(response);

                if (res.status === 'success') {
                    Swal.fire({
                        icon: 'success',
                        title: 'Actualizado',
                        text: res.message
                    }).then(() => {
                        location.reload();
                    });
                } else {
                    Swal.fire('Error', 'No se pudo actualizar', 'error');
                }
            }
        });
    });

    // =========================
    // MODAL PROGRAMAS
    // =========================
    $(document).on('click', '.btn-programas', function (e) {
        e.preventDefault();
        e.stopPropagation();

        // --- NUEVO: Capturar el nombre desde la tabla ---
        // Buscamos la fila (tr) y luego la celda del nombre (columna 2)
        let fila = $(this).closest('tr');
        let nombreDocente = fila.find('td:eq(1)').text(); 
        
        // Inyectamos el nombre en el span que creamos arriba
        $('#nombreDocenteModal').text(nombreDocente);
        // -----------------------------------------------

        docenteSeleccionadoId = $(this).data('id');

        $.ajax({
            url: 'controlador/obtener_programas.php',
            type: 'POST',
            data: { docente_id: docenteSeleccionadoId },
            dataType: 'json',
            success: function (res) {

                let tbody = $('#tablaProgramas tbody');
                tbody.empty();

                let imparteDocencia = (res.imparte_docencia == 1);

                $('#switchClase').prop('checked', imparteDocencia);
                toggleInterfazDocencia(imparteDocencia);

                if (res.programas && res.programas.length > 0) {
                    res.programas.forEach(function (prog) {
                        tbody.append(`
                            <tr data-id="${prog.id}">
                                <td>${prog.programa_educativo}</td>
                                <td>${prog.numero_horas}</td>
                                <td>
                                    <button class="btn btn-sm btn-primary btn-editar-prog">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button class="btn btn-sm btn-danger btn-eliminar-prog">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        `);
                    });
                } else {
                    tbody.append('<tr class="no-data"><td colspan="3" class="text-center">No hay programas registrados</td></tr>');
                }

                actualizarSelectProgramas();
            }
        });
    });

    // =========================
    // AGREGAR PROGRAMA
    // =========================
    $('#btnAgregar').on('click', function () {

        let programa = $('#selectPrograma').val();
        let horas = $('#inputHoras').val();

        if (!programa || !horas) {
            Swal.fire('Error', 'Completa los campos', 'error');
            return;
        }

        $.ajax({
            url: 'controlador/agregar_programa.php',
            type: 'POST',
            data: {
                programa_educativo: programa,
                numero_horas: horas,
                docente_id: docenteSeleccionadoId
            },
            success: function (response) {

                let res = JSON.parse(response);

                if (res.status === 'success') {
                    huboCambiosEnProgramas = true;

                    $('.no-data').remove();

                    $('#tablaProgramas tbody').append(`
                        <tr data-id="${res.id}">
                            <td>${programa}</td>
                            <td>${horas}</td>
                            <td>
                                <button class="btn btn-sm btn-primary btn-editar-prog">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button class="btn btn-sm btn-danger btn-eliminar-prog">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </td>
                        </tr>
                    `);

                    $('#inputHoras').val('');
                    actualizarSelectProgramas();

                    Swal.fire('Éxito', 'Programa guardado', 'success');
                }
            }
        });
    });

    // =========================
    // ELIMINAR PROGRAMA
    // =========================
    $(document).on('click', '.btn-eliminar-prog', function () {

        let fila = $(this).closest('tr');
        let id = fila.data('id');

        Swal.fire({
            title: '¿Eliminar programa?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Sí'
        }).then((result) => {

            if (result.isConfirmed) {

                $.ajax({
                    url: 'controlador/eliminar_programa.php',
                    type: 'POST',
                    data: { id: id },
                    success: function (response) {
                        let res = JSON.parse(response);

                        if (res.status === 'success') {
                            huboCambiosEnProgramas = true;
                            fila.remove();
                            
                            // SI YA NO QUEDAN PROGRAMAS, DESACTIVAR EL SWITCH VISUALMENTE
                            if (res.total_restante == 0) {
                                $('#switchClase').prop('checked', false);
                                toggleInterfazDocencia(false);
                                // Agregar fila de "No hay programas"
                                $('#tablaProgramas tbody').append('<tr class="no-data"><td colspan="3" class="text-center">No hay programas registrados</td></tr>');
                            }
                            
                            actualizarSelectProgramas();
                            Swal.fire('Eliminado', '', 'success');
                        }
                    }
                });
            }
        });
    });

    // =========================
    // EDITAR PROGRAMA
    // =========================
    // 1. Inicializa el Select2 para el modal de edición (Agrégalo en $(document).ready)
    $('#editNombreProg').select2({
        theme: 'bootstrap-5',
        dropdownParent: $('#modalEditarPrograma'),
        minimumResultsForSearch: 0, // Filtro siempre visible
        width: '100%'
    });

    // Función para abrir el modal de edición
    $(document).on('click', '.btn-editar-prog', function () {
        filaActual = $(this).closest('tr');
        let nombreActual = filaActual.find('td').eq(0).text().trim();
        let horasActual = filaActual.find('td').eq(1).text().trim();

        // 1. Habilitar todo primero
        $('#editNombreProg option').prop('disabled', false);

        // 2. Bloquear los programas que YA están en la tabla, EXCEPTO el que estamos editando
        $('#tablaProgramas tbody tr').each(function () {
            let nombreEnTabla = $(this).find('td').eq(0).text().trim();
            if (nombreEnTabla !== nombreActual) {
                $('#editNombreProg option').filter(function () {
                    return $(this).text().trim() === nombreEnTabla;
                }).prop('disabled', true);
            }
        });

        // 3. Cargar datos y refrescar Select2
        $('#editNombreProg').val(nombreActual).trigger('change');
        $('#editHorasProg').val(horasActual);

        new bootstrap.Modal(document.getElementById('modalEditarPrograma')).show();
    });

    // =========================
    // GUARDAR EDICIÓN PROGRAMA
    // =========================
    $('#btnGuardarEdicion').on('click', function () {
        let nuevoNombre = $('#editNombreProg').val();
        let nuevasHoras = $('#editHorasProg').val();
        let id = filaActual.data('id');

        $.ajax({
            url: 'controlador/editar_programa.php',
            type: 'POST',
            data: {
                id: id,
                programa_educativo: nuevoNombre, // Enviamos el nombre por si cambió
                numero_horas: nuevasHoras
            },
            success: function (response) {
                let res = JSON.parse(response);
                if (res.status === 'success') {
                    huboCambiosEnProgramas = true;
                    filaActual.find('td').eq(0).text(nuevoNombre);
                    filaActual.find('td').eq(1).text(nuevasHoras);
                    
                    bootstrap.Modal.getInstance(document.getElementById('modalEditarPrograma')).hide();
                    Swal.fire('Actualizado', 'El registro se actualizó correctamente', 'success');
                    
                    actualizarSelectProgramas(); // Refrescar el select principal de agregar
                }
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

    // =========================
    // SWITCH DOCENCIA
    // =========================
    $(document).on('change', '#switchClase', function () {
        let estado = $(this).is(':checked') ? 1 : 0;
        let id = docenteSeleccionadoId;

        $.ajax({
            url: 'controlador/actualizar_docencia.php',
            type: 'POST',
            data: { id: id, docencia: estado },
            success: function (response) {
                // ESTA ES LA LÍNEA QUE DEBES AGREGAR O VERIFICAR
                huboCambiosEnProgramas = true;

                toggleInterfazDocencia(estado === 1);

                if (estado === 0) {
                    $('#tablaProgramas tbody').empty();
                    actualizarSelectProgramas();
                }

                const Toast = Swal.mixin({
                    toast: true,
                    position: 'top-end',
                    showConfirmButton: false,
                    timer: 3000,
                    timerProgressBar: true
                });

                Toast.fire({
                    icon: 'success',
                    title: 'Estado de docencia actualizado'
                });
            }
        });
    });

    // =========================
    // PRODEP / SNII
    // =========================
    $(document).on('change', '#edit_prodep', function () {
        toggleFieldsCheckbox('edit_prodep', ['edit_fecha_iniciopro', 'edit_fecha_terminopro']);
    });

    $(document).on('change', '#edit_snii', function () {
        toggleFieldsCheckbox('edit_snii', ['edit_catonivel', 'edit_fecha_iniciosnii', 'edit_fecha_terminosnii']);
    });

    // =========================
    // LIMPIAR MODALES
    // =========================
    /* $(document).on('hidden.bs.modal', '.modal', function () {
        $('.modal-backdrop').remove();
        $('body').removeClass('modal-open');
        $('body').css('overflow', '');
        $('body').css('padding-right', '');
    }); */

    // =========================
    // FILTRO GLOBAL
    // =========================
    $('#filtroPersonalizado').on('keyup', function () {
        let tabla = $('#tablaDinamica').DataTable();
        tabla.search(this.value).draw();
    });

    $(window).on('resize', function () {
        clearTimeout(window.resizedFinished);

        window.resizedFinished = setTimeout(function () {
            inicializarTabla();
        }, 300);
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

// =========================
// LÍNEA DE INVESTIGACIÓN (FUNCIÓN QUE FALTABA)
// =========================
// Esta función revisa si el valor guardado en la base de datos existe entre
// las opciones del select #edit_linea_investigacion. Si existe, lo selecciona.
// Si no existe (o viene vacío/null), deja seleccionada la opción "Ninguna".
function actualizarLineas(lineaGuardada) {
    if (lineaGuardada && $('#edit_linea_investigacion option[value="' + lineaGuardada + '"]').length > 0) {
        $('#edit_linea_investigacion').val(lineaGuardada);
    } else {
        $('#edit_linea_investigacion').val('Ninguna');
    }
}

document.addEventListener('DOMContentLoaded', function () {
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