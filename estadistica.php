<?php
    session_set_cookie_params(0);
    session_start();

    $_SESSION['ultimo_acceso'] = time();

    // --- NUEVO: Evitar que el navegador guarde los datos en caché ---
    header("Cache-Control: no-cache, no-store, must-revalidate"); 
    header("Pragma: no-cache"); 
    header("Expires: 0");

    // Verificar si el usuario está autenticado
    if (empty($_SESSION["id"])) {
        header("location: login.php");
        exit();
    }

    $rol_u = $_SESSION["tipo"];
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SIE-ICBI | Estadisticas</title>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link rel="icon" href="https://cdn-icons-png.flaticon.com/512/2942/2942813.png" type="image/png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/estadistica.css">
    <style>
        .btn-importar{
            background: linear-gradient(135deg, #f59e0b, #f97316);
            border: none;
            color: white;
            font-weight: 600;
            transition: all .25s ease;
        }

        .btn-importar:hover{
            transform: translateY(-2px);
            box-shadow: 0 8px 18px rgba(249, 115, 22, 0.35);
            color: white;
        }

        .btn-importar:active{
            transform: scale(0.98);
        }
    </style>
</head>
<body>
    <script>
        let timeout;
        const logoutTime = 5 * 60 * 1000; // 10 minutos

        function resetTimer() {
            clearTimeout(timeout);
            // Dentro de tu resetTimer
            timeout = setTimeout(() => {
                detenerDetectores();

                // 1. Avisamos al servidor INMEDIATAMENTE que cierre la sesión en PHP
                // Usamos fetch para que sea silencioso antes de mostrar el mensaje
                fetch('controlador/cerrar_sesion.php')
                .then(() => {
                    // 2. Una vez que el servidor la destruyó, mostramos el mensaje
                    Swal.fire({
                        title: 'Sesión expirada',
                        text: 'Tu sesión ha sido cerrada por inactividad.',
                        icon: 'warning',
                        confirmButtonText: 'Ir al inicio',
                        allowOutsideClick: false,
                        allowEscapeKey: false
                    }).then(() => {
                        window.location.href = 'login.php'; // O tu página de inicio
                    });
                });

            }, logoutTime);
        }

        function detenerDetectores() {
            document.onmousemove = null;
            document.onkeypress = null;
            document.onscroll = null;
            document.onclick = null;
        }

        window.onload = resetTimer;
        document.onmousemove = resetTimer;
        document.onkeypress = resetTimer;
        document.onscroll = resetTimer;
        document.onclick = resetTimer;
    </script>

    <nav class="navbar navbar-expand-lg navbar-dark custom-blue">
        <div class="container-fluid">
            <a class="navbar-brand fw-bold" href="#">SIE-ICBI</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item"><a class="nav-link" href="home.php">Home</a></li>
                    <li class="nav-item"><a class="nav-link" href="registrar.php">Registrar</a></li>
                    <li class="nav-item"><a class="nav-link" href="consulta.php">Consulta</a></li>
                    <li class="nav-item"><a class="nav-link" href="monitoreo.php" <?php if (strpos($rol_u, 'Academico') === 0 && strlen($rol_u) > 9) echo "hidden"; ?>>Monitoreo</a></li>
                    <li class="nav-item"><a class="nav-link active" href="estadistica.php" <?php if (strpos($rol_u, 'Academico') === 0 && strlen($rol_u) > 9) echo "hidden"; ?>>Estadistica</a></li>
                    <li class="nav-item"><a class="nav-link" href="911.php" <?php if (strpos($rol_u, 'Academico') === 0 && strlen($rol_u) > 9) echo "hidden"; ?>>911</a></li>
                    <li class="nav-item"><a class="nav-link" href="usuarios.php" <?php if (strpos($rol_u, 'Academico') === 0 && strlen($rol_u) > 9) echo "hidden"; ?>>Usuarios</a></li>
                    <li class="nav-item"><a class="nav-link text-warning" href="controlador/cerrar_sesion.php">Salir</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <main class="container py-4">
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
            <div>
                <h1 class="mb-1 fs-3 fw-semibold">Estadísticas del Personal Académico</h1>
                <small class="text-muted">Consulta general y exportación de información académica</small>
            </div>

            <div class="d-flex gap-2">
                <!-- Botón que activa la ventana modal -->
                <button type="button" 
                        class="btn btn-importar shadow-sm" 
                        data-bs-toggle="modal" 
                        data-bs-target="#modalImportarExcel">
                    <i class="fa-solid fa-cloud-arrow-up me-2"></i>Importar Excel
                </button>

                <!-- Estructura de la Ventana Modal -->
                <div class="modal fade" id="modalImportarExcel" tabindex="-1" aria-labelledby="modalImportarExcelLabel" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title" id="modalImportarExcelLabel">
                                    <i class="fa-solid fa-file-excel text-success me-2"></i>Importar Registros de Docentes
                                </h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            
                            <!-- El formulario envuelve el cuerpo y el pie del modal -->
                            <form action="controlador/importar_general.php" method="POST" enctype="multipart/form-data">
                                <div class="modal-body">
                                    <p class="text-muted small">
                                        Selecciona el archivo de Excel (.xlsx, .xls) con las columnas correspondientes. El sistema validará por RFC, No. Empleado y Fecha de Nacimiento.
                                    </p>
                                    
                                    <div class="mb-3">
                                        <label for="archivo_excel" class="form-label fw-bold">Archivo Excel:</label>
                                        <input type="file" name="archivo_excel" id="archivo_excel" accept=".xlsx, .xls, .csv" class="form-control" required>
                                    </div>
                                </div>
                                
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                                    <button type="submit" name="btn_importar" class="btn btn-success">
                                        <i class="fa-solid fa-cloud-arrow-up me-1"></i> Procesar e Importar
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <a href="controlador/exportar_general.php" class="btn btn-primary shadow-sm">
                    <i class="fa-solid fa-file-excel me-2"></i>Exportar Excel
                </a>

                <a href="consulta.php" class="btn btn-outline-success shadow-sm">
                    <i class="fa-solid fa-table-list me-2"></i>Ver registros
                </a>
            </div>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-md-3">
                <div class="card stat-card stat-blue text-white h-100 position-relative">
                    <div class="card-body">
                        <h5 class="card-title">Total de registros</h5>
                        <h2 class="display-5" id="docente_global_activos">0</h2>
                        <p class="mb-0 text-white-50"><span id="docente_global">0</span> registros históricos</p>

                        <div class="position-absolute bottom-0 end-0 m-2 d-flex gap-1">
                            <form action="controlador/exportar_registros_activos.php" method="POST">
                                <button type="submit" class="btn btn-sm btn-light opacity-75 shadow-sm" title="Descargar Todos los Activos">
                                    <i class="fa-solid fa-user-check text-primary"></i>
                                </button>
                            </form>
                            <form action="controlador/exportar_registros_totales.php" method="POST">
                                <button type="submit" class="btn btn-sm btn-light opacity-75 shadow-sm" title="Descargar Censo Histórico">
                                    <i class="fa-solid fa-database text-primary"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stat-card stat-blue text-white h-100 position-relative">
                    <div class="card-body">
                        <h5 class="card-title">Registros Año Actual</h5>
                        <h2 class="display-5" id="registrados_actual_activos">0</h2>
                        <p class="mb-0 text-white-50"><span id="total_actual">0</span> ingresos en 2026</p>

                        <div class="position-absolute bottom-0 end-0 m-2 d-flex gap-1">
                            <form action="controlador/exportar_actual_activos.php" method="POST">
                                <button type="submit" class="btn btn-sm btn-light opacity-75 shadow-sm" title="Activos 2026">
                                    <i class="fa-solid fa-user-plus text-primary"></i>
                                </button>
                            </form>
                            <form action="controlador/exportar_actual_totales.php" method="POST">
                                <button type="submit" class="btn btn-sm btn-light opacity-75 shadow-sm" title="Total 2026">
                                    <i class="fa-solid fa-calendar-check text-primary"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stat-card stat-blue text-white h-100 position-relative">
                    <div class="card-body">
                        <h5 class="card-title">Registros Años Anteriores</h5>
                        <h2 class="display-5" id="registrados_anterior_activos">0</h2>
                        <p class="mb-0 text-white-50"><span id="total_anterior">0</span> ingresos históricos</p>

                        <div class="position-absolute bottom-0 end-0 m-2 d-flex gap-1">
                            <form action="controlador/exportar_anterior_activos.php" method="POST">
                                <button type="submit" class="btn btn-sm btn-light opacity-75 shadow-sm" title="Activos años anteriores">
                                    <i class="fa-solid fa-user-clock text-primary"></i>
                                </button>
                            </form>
                            <form action="controlador/exportar_anterior_totales.php" method="POST">
                                <button type="submit" class="btn btn-sm btn-light opacity-75 shadow-sm" title="Total años anteriores">
                                    <i class="fa-solid fa-history text-primary"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stat-card stat-blue text-white h-100 position-relative">
                    <div class="card-body">
                        <h5 class="card-title">Total docentes activos</h5>
                        <h2 class="display-5" id="activos_docentes">0</h2>
                        <p class="mb-0 text-white-50"><span id="total_docentes">0</span> totales</p>

                        <div class="position-absolute bottom-0 end-0 m-2 d-flex gap-1">
                            <form action="controlador/exportar_docentes_activos.php" method="POST">
                                <button type="submit" class="btn btn-sm btn-light opacity-75 shadow-sm" title="Descargar Docentes Filtrados">
                                    <i class="fa-solid fa-user-check text-primary"></i>
                                </button>
                            </form>
                            <form action="controlador/exportar_docentes_totales.php" method="POST">
                                <button type="submit" class="btn btn-sm btn-light opacity-75 shadow-sm" title="Descargar Total General">
                                    <i class="fa-solid fa-users text-primary"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>            
            <div class="col-md-3">
                <div class="card stat-card stat-blue text-white h-100 position-relative">
                    <div class="card-body">
                        <h5 class="card-title">Invest. por México</h5>
                        <h2 class="display-5" id="activos_invesmx">0</h2>
                        <p class="mb-0 text-white-50"><span id="total_invesmx">0</span> totales</p>

                        <div class="position-absolute bottom-0 end-0 m-2 d-flex gap-1">
                            <form action="controlador/exportar_invesmx_activos.php" method="POST">
                                <button type="submit" class="btn btn-sm btn-light opacity-75 shadow-sm" title="Descargar Activos">
                                    <i class="fa-solid fa-user-check text-primary"></i>
                                </button>
                            </form>
                            <form action="controlador/exportar_invesmx_todos.php" method="POST">
                                <button type="submit" class="btn btn-sm btn-light opacity-75 shadow-sm" title="Descargar Todos">
                                    <i class="fa-solid fa-users text-primary"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stat-card stat-blue text-white h-100 position-relative">
                    <div class="card-body">
                        <h5 class="card-title">Total Postdoctorado</h5>
                        <h2 class="display-5" id="activos_postdoc">0</h2>
                        <p class="mb-0 text-white-50"><span id="total_postdoc">0</span> totales</p>

                        <div class="position-absolute bottom-0 end-0 m-2 d-flex gap-1">
                            <form action="controlador/exportar_postdoc_activos.php" method="POST">
                                <button type="submit" class="btn btn-sm btn-light opacity-75 shadow-sm" title="Descargar Activos">
                                    <i class="fa-solid fa-user-graduate text-primary"></i>
                                </button>
                            </form>
                            <form action="controlador/exportar_postdoc_todos.php" method="POST">
                                <button type="submit" class="btn btn-sm btn-light opacity-75 shadow-sm" title="Descargar Todos">
                                    <i class="fa-solid fa-users text-primary"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stat-card stat-green text-white h-100 position-relative"> <div class="card-body">
                        <h5 class="card-title">Docentes con SNII</h5>
                        <h2 class="display-5" id="total_snii">0</h2>
                        <p class="mb-0"><span id="porcentaje_snii">0</span>% del total PTC</p>
                        
                        <form action="controlador/exportar_snii.php" method="POST" class="position-absolute bottom-0 end-0 m-2">
                            <button type="submit" class="btn btn-sm btn-light opacity-75 shadow-sm" title="Descargar Excel SNII">
                                <i class="fa-solid fa-file-download text-success"></i>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stat-card stat-cyan text-white h-100 position-relative">
                    <div class="card-body">
                        <h5 class="card-title">Docentes con PRODEP</h5>
                        <h2 class="display-5" id="total_prodep">0</h2>
                        <p class="mb-0"><span id="porcentaje_prodep">0</span>% del total PTC</p>
                        
                        <form action="controlador/exportar_prodep.php" method="POST" class="position-absolute bottom-0 end-0 m-2">
                            <button type="submit" class="btn btn-sm btn-light opacity-75 shadow-sm" title="Descargar Excel PRODEP">
                                <i class="fa-solid fa-file-download text-info"></i>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stat-card text-white h-100 position-relative" style="background: linear-gradient(135deg, #4f46e5, #6366f1);">
                    <div class="card-body">
                        <h5 class="card-title">SNII + PRODEP</h5>
                        <h2 class="display-5" id="total_ambos">0</h2>
                        <p class="mb-0 text-white-50">Ambos vigentes y activos</p>

                        <div class="position-absolute bottom-0 end-0 m-2">
                            <form action="controlador/exportar_snii_prodep.php" method="POST">
                                <button type="submit" class="btn btn-sm btn-light opacity-75 shadow-sm" title="Descargar SNII + PRODEP">
                                    <i class="fa-solid fa-file-arrow-down" style="color: #4f46e5;"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
                <div class="col-md-3">
    <div class="card stat-card stat-red text-white h-100">
        <div class="card-body">
            <h5 class="card-title">Tipo de contratacion</h5>
            <div class="d-flex justify-content-between mt-2">

                <div class="position-relative pe-2">
                    <div class="small">PTC</div>
                    <div class="d-flex align-items-center gap-2">
                        <h4 id="total_ptc" class="mb-0">0</h4>
                        <form action="controlador/exportar_ptc.php" method="POST">
                            <button type="submit" class="btn btn-link text-white p-0 opacity-75" title="Excel PTC">
                                <i class="fa-solid fa-circle-down"></i>
                            </button>
                        </form>
                    </div>
                </div>

                <div class="position-relative px-2 border-start border-white-50">
                    <div class="small">PXA</div>
                    <div class="d-flex align-items-center gap-2">
                        <h4 id="total_pxa" class="mb-0">0</h4>
                        <form action="controlador/exportar_pxa.php" method="POST">
                            <button type="submit" class="btn btn-link text-white p-0 opacity-75" title="Excel PXA">
                                <i class="fa-solid fa-circle-down"></i>
                            </button>
                        </form>
                    </div>
                </div>

                <div class="position-relative ps-2 border-start border-white-50">
                    <div class="small">Técnicos</div>
                    <div class="d-flex align-items-center gap-2">
                        <h4 id="total_tecnicos" class="mb-0">0</h4>
                        <form action="controlador/exportar_tecnicos.php" method="POST">
                            <button type="submit" class="btn btn-link text-white p-0 opacity-75" title="Excel Técnicos">
                                <i class="fa-solid fa-circle-down"></i>
                            </button>
                        </form>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>
<div class="col-md-3">
    <div class="card stat-card stat-red text-white h-100">
        <div class="card-body">
            <h5 class="card-title">PTC por Grado</h5>
            <div class="d-flex justify-content-between mt-2">

                <div class="position-relative pe-2">
                    <div class="small">Doctorado</div>
                    <div class="d-flex align-items-center gap-2">
                        <h4 id="ptc_doctorado" class="mb-0">0</h4>
                    </div>
                </div>

                <div class="position-relative px-2 border-start border-white-50">
                    <div class="small">Maestría</div>
                    <div class="d-flex align-items-center gap-2">
                        <h4 id="ptc_maestria" class="mb-0">0</h4>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>
            <div class="col-md-3">
                <div class="card stat-card stat-yellow text-white h-100 position-relative">
                    <div class="card-body">
                        <h5 class="card-title">Programas Educativos</h5>
                        <h2 class="display-5" id="total_programas">0</h2>
                        <p class="mb-0 text-white-50"><span id="promedio_horas">0</span> horas en promedio</p>

                        <div class="position-absolute bottom-0 end-0 m-2">
                            <form action="controlador/exportar_programas.php" method="POST">
                                <button type="submit" class="btn btn-sm btn-light opacity-75 shadow-sm" title="Descargar Reporte de Programas">
                                    <i class="fa-solid fa-file-circle-check text-warning"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stat-card stat-yellow text-white h-100 position-relative">
                    <div class="card-body">
                        <h5 class="card-title">Áreas Académicas</h5>
                        <h2 class="display-5" id="total_areas_v2">0</h2> 
                        <p class="mb-0 text-white-50">Distribución de personal activo</p>
                        
                        <div class="position-absolute bottom-0 end-0 m-2">
                            <form action="controlador/exportar_areas.php" method="POST">
                                <button type="submit" class="btn btn-sm btn-light opacity-75 shadow-sm" title="Descargar Reporte de Áreas">
                                    <i class="fa-solid fa-layer-group text-warning"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-lg-6">
                <div class="card h-100 shadow-sm">
                    <div class="card-header fw-semibold">Docentes recientemente agregados</div>
                    <ul class="list-group list-group-flush" id="lista_recientes">
                        <li class="list-group-item text-muted">Cargando datos...</li>
                    </ul>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="card h-100 shadow-sm">
                    <div class="card-header fw-semibold">Docentes con proximo vencimiento SNII/PRODEP</div>
                    <ul class="list-group list-group-flush" id="lista_vencer">
                        <li class="list-group-item text-muted">Cargando datos...</li>
                    </ul>
                </div>
            </div>
        </div>

        <div class="row mb-3">
            <div class="col-12">
                <h3 class="fs-4 mb-0">Graficos estadisticos</h3>
            </div>
        </div>

        <div class="row g-3">
            <div class="col-lg-6">
                <div class="card h-100 shadow-sm">
                    <div class="card-header">Distribución por nivel (sin Investigador por México ni Postdoctorado)</div>
                    <div class="card-body chart-wrap"><canvas id="chart_nivel_snii"></canvas></div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="card h-100 shadow-sm">
                    <div class="card-header">Distribucion PRODEP (sin Investigador por México ni Postdoctorado)</div>
                    <div class="card-body chart-wrap"><canvas id="chart_prodep"></canvas></div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="card h-100 shadow-sm">
                    <div class="card-header">Distribucion SNII (sin Investigador por México ni Postdoctorado)</div>
                    <div class="card-body chart-wrap"><canvas id="chart_snii"></canvas></div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="card h-100 shadow-sm">
                    <div class="card-header">Nivel de habilitacion (sin Investigador por México ni Postdoctorado)</div>
                    <div class="card-body chart-wrap"><canvas id="chart_grado"></canvas></div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="card h-100 shadow-sm">
                    <div class="card-header">Estado de actividad (General)</div>
                    <div class="card-body chart-wrap"><canvas id="chart_actividad"></canvas></div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="card h-100 shadow-sm">
                    <div class="card-header">Carga horaria por programa (General)</div>
                    <div class="card-body chart-wrap"><canvas id="chart_horas"></canvas></div>
                </div>
            </div>
        </div>
    </main>

    <footer class="custom-blue text-white text-center py-3 mt-5">
        <div class="container"><small>&copy; <span id="footer-year"></span> Sistema de Consultas - ICBI. Todos los derechos reservados.</small></div>
    </footer>

    <script>
        // ---- 1. Detectar navegación interna (clic en enlaces del mismo sitio) ----
        document.addEventListener('click', function(e) {
            let enlace = e.target.closest('a');
            if (enlace && enlace.href) {
                let url = new URL(enlace.href);
                // Si es del mismo dominio y no abre en nueva pestaña
                if (url.origin === window.location.origin && enlace.target !== '_blank') {
                    sessionStorage.setItem('navegando', 'true');
                }
            }
        });

        // ---- 2. Al cargar la página, limpiar la bandera ----
        sessionStorage.removeItem('navegando');

        // ---- 3. Cierre de sesión al cerrar la pestaña (pero no si es navegación interna) ----
        window.addEventListener('unload', function() {
            if (sessionStorage.getItem('navegando') === 'true') {
                sessionStorage.removeItem('navegando');
                return; // No cerramos sesión porque estamos navegando dentro del sitio
            }
            // Si no hay bandera, es un cierre real de pestaña/navegador
            fetch('controlador/cerrar_sesion.php?auto=true', {
                method: 'GET',
                keepalive: true
            }).catch(e => console.log("Error al cerrar sesión:", e));
        });

        // ---- 4. Heartbeat opcional ----
        setInterval(function() {
            if (document.visibilityState === 'visible') {
                fetch('controlador/mantener_viva.php').catch(e => console.log);
            }
        }, 20000);

        // ---- 5. Año dinámico ----
        document.getElementById('footer-year').textContent = new Date().getFullYear();
        document.getElementById('year-span').textContent = new Date().getFullYear();
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="js/estadistica.js"></script>

    <!-- ======================================================================= -->
    <!-- CONTROL DE ALERTAS DE IMPORTACIÓN DE EXCEL (SWEETALERT2)                -->
    <!-- ======================================================================= -->

    <!-- Librería de SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <?php
    // Caso 1: Importación exitosa
    if (isset($_SESSION['import_success']) && $_SESSION['import_success'] === true): 
        $tot_nuevos = $_SESSION['import_nuevos'] ?? 0;
        $tot_actualizados = $_SESSION['import_actualizados'] ?? 0;
    ?>
        <script>
            document.addEventListener("DOMContentLoaded", function() {
                Swal.fire({
                    icon: 'success',
                    title: '¡Registro exitoso!',
                    html: `
                        <div style="text-align: left; padding: 5px 0 5px 20px; font-family: sans-serif;">
                            <p style="font-size: 1.05rem; margin-bottom: 10px; color: #4a5568;">
                                🔹 Se agregaron <strong><?php echo $tot_nuevos; ?></strong> registros nuevos.
                            </p>
                            <p style="font-size: 1.05rem; margin-top: 0; color: #4a5568;">
                                🔸 Se actualizaron <strong><?php echo $tot_actualizados; ?></strong> registros existentes.
                            </p>
                        </div>
                    `,
                    confirmButtonColor: '#3085d6',
                    confirmButtonText: 'Aceptar'
                });
            });
        </script>
    <?php 
        // Limpiar variables para evitar bucles de alertas al recargar con F5
        unset($_SESSION['import_success']);
        unset($_SESSION['import_nuevos']);
        unset($_SESSION['import_actualizados']);
    endif; 

    // Caso 2: Captura de errores estructurales
    if (isset($_SESSION['import_error'])): 
        $error_msg = $_SESSION['import_error'];
    ?>
        <script>
            document.addEventListener("DOMContentLoaded", function() {
                Swal.fire({
                    icon: 'error',
                    title: 'Error en la Importación',
                    text: <?php echo json_encode($error_msg); ?>,
                    confirmButtonColor: '#d33',
                    confirmButtonText: 'Cerrar'
                });
            });
        </script>
    <?php 
        unset($_SESSION['import_error']);
    endif; 
    ?>
</body>
</html>
