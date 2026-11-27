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

require_once 'conexion/conexion.php';

/* =====================================================
   CONSULTA PRINCIPAL MEJORADA
===================================================== */
$query = "SELECT 
            m.id,
            m.id_docente,
            d.apellido_paterno,
            d.apellido_materno,
            d.nombre,
            d.estado,
            m.fecha_registro,
            u1.username AS usuario_registro,
            m.fecha_actualizacionD,
            u2.username AS usuario_actualizacionD,
            m.fecha_actualizacionM,
            u3.username AS usuario_actualizacionM
          FROM appSIP_monitoreo m
          INNER JOIN appSIP_docente d ON m.id_docente = d.id
          LEFT JOIN auth_user u1 ON m.registro_usuario = u1.id
          LEFT JOIN auth_user u2 ON m.actualizacion_usuarioD = u2.id
          LEFT JOIN auth_user u3 ON m.actualizacion_usuarioM = u3.id";

$resultado = $conn->query($query);

/* =====================================================
   CONTEO TOTAL FILTRADO (Versión recomendada)
===================================================== */
// Aseguramos que haya un espacio antes de concatenar para evitar "FROM appSIP_docenteWHERE..."
$queryCount = "SELECT COUNT(*) as total FROM appSIP_monitoreo";
$resCount = $conn->query($queryCount);

if ($resCount) {
    $rowRes = $resCount->fetch_assoc();
    $totalDocentes_count = $rowRes['total'];
} else {
    $totalDocentes_count = 0; // Por si la consulta falla
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SIE-ICBI | Monitoreo</title>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link rel="icon" href="https://cdn-icons-png.flaticon.com/512/2942/2942813.png" type="image/png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.5.0/css/responsive.bootstrap5.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.1/css/buttons.bootstrap5.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/monitoreo.css">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet" />
    <style>
        .titulo-consultas{
            display: inline-block;
            font-weight: bold;
            font-size: 35px;
            margin-bottom: 30px;
            cursor: pointer;
        }

        .titulo-consultas span{
            position: relative;
            display: inline-block;
            color: #222;
            transition: color 0.5s ease;
        }

        .titulo-consultas span::after{
            content: "|";
            position: absolute;
            right: -10px;
            top: 0;
            opacity: 0;
            color: #007bff;
            transition: all 0.5s ease;
        }

        .titulo-consultas:hover span{
            color: #007bff;
        }

        .titulo-consultas:hover span::after{
            opacity: 1;
            right: -15px;
        }
        .btn-estilo{
            border: 2px solid #333 !important;
            border-radius: 6px !important;
            padding: 4px 10px !important;
            margin-right: 8px !important;
            font-size: 12px !important;
            color: white !important;
            font-weight: bold !important;
            box-shadow: 1px 1px 0px #222;
            transition: all 0.2s ease;
        }

        .btn-estilo:hover{
            transform: translateY(-1px);
            box-shadow: 2px 2px 0px #111;
        }

        .btn-copy{
            background-color: #7fa8e6 !important;
        }

        .btn-csv{
            background-color: #73d08c !important;
        }

        .btn-excel{
            background-color: #f2d46f !important;
            color: black !important;
        }

        .btn-pdf{
            background-color: #ef8c8c !important;
        }

        .btn-print{
            background-color: #7fd0e8 !important;
            color: black !important;
        }

        .btn-clear{
            background-color: #666 !important;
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
                    <li class="nav-item"><a class="nav-link active" href="monitoreo.php" <?php if (strpos($rol_u, 'Academico') === 0 && strlen($rol_u) > 9) echo "hidden"; ?>>Monitoreo</a></li>
                    <li class="nav-item"><a class="nav-link" href="estadistica.php" <?php if (strpos($rol_u, 'Academico') === 0 && strlen($rol_u) > 9) echo "hidden"; ?>>Estadística</a></li>
                    <li class="nav-item"><a class="nav-link" href="911.php" <?php if (strpos($rol_u, 'Academico') === 0 && strlen($rol_u) > 9) echo "hidden"; ?>>911</a></li>
                    <li class="nav-item"><a class="nav-link" href="usuarios.php" <?php if (strpos($rol_u, 'Academico') === 0 && strlen($rol_u) > 9) echo "hidden"; ?>>Usuarios</a></li>
                    <li class="nav-item"><a class="nav-link text-warning" href="controlador/cerrar_sesion.php">Salir</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="info-ticker d-flex align-items-center mb-4 shadow-sm">
            <div class="ticker-label custom-blue text-white px-3 py-2">
                Registros <i class="fas fa-arrow-right ms-2"></i>
            </div>
            <div class="ticker-content flex-grow-1 bg-white py-2 overflow-hidden">
                <div class="ticker-text">
                    <span>
                        <i class="fas fa-history me-2"></i> 
                        <strong>Historial de docentes</strong> -> 
                        <?php echo $totalDocentes_count; ?> registro(s) almacenado(s) en la base de datos.
                    </span>
                </div>
            </div>
        </div>

        <div class="row align-items-center mb-4 gy-3">
            <div class="col-md-2 d-none d-md-block"></div>

            <div class="col-12 col-md-8 text-center">
                <div style="text-align:center;">
                    <h2 class="titulo-consultas">
                        <span>Bienvenido al Apartado de Monitoreo</span>
                    </h2>
                </div>
            </div>

            <div class="col-12 col-md-2 text-center text-md-end">
                <a href="controlador/exportar_monitoreo.php" 
                class="btn btn-success shadow-sm w-100 w-md-auto px-3 py-2">
                    <i class="fas fa-file-excel"></i> Exportar
                    <span class="d-md-none ms-2">Exportar Excel</span> </a>
            </div>
        </div>

        <div class="card shadow-sm p-4 bg-white mb-5 border-0">
            <table id="tablaDinamica" class="table table-striped table-hover dt-responsive nowrap w-100">
                <thead class="table-light">
                    <tr>
                        <th>ID Doc</th>
                        <th>Docente</th>
                        <th>Estado</th>
                        <th>Registro</th>
                        <th>Usuario</th>
                        <th>Act.Datos</th>
                        <th>U.Datos</th>
                        <th>Act.Materias</th>
                        <th>U.Materias</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($row = $resultado->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo $row['id_docente']; ?></td>
                        <td><?php echo $row['apellido_paterno'] . ' ' . $row['apellido_materno'] . ' ' . $row['nombre']; ?></td>
                        <td>
                            <span class="badge <?php echo ($row['estado'] == 1) ? 'bg-success' : 'bg-danger'; ?>">
                                <?php echo ($row['estado'] == 1) ? 'Laborando' : 'Retirado'; ?>
                            </span>
                        </td>
                        <td><?php echo $row['fecha_registro']; ?></td>
                        <td><?php echo $row['usuario_registro']; ?></td>
                        <td><?php echo $row['fecha_actualizacionD']; ?></td>
                        <td><?php echo $row['usuario_actualizacionD']; ?></td>
                        <td><?php echo $row['fecha_actualizacionM']; ?></td>
                        <td><?php echo $row['usuario_actualizacionM']; ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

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

    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.datatables.net/responsive/2.5.0/js/dataTables.responsive.min.js"></script>
    <script src="https://cdn.datatables.net/responsive/2.5.0/js/responsive.bootstrap5.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/dataTables.buttons.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.bootstrap5.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/pdfmake.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/vfs_fonts.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.html5.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.print.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script src="js/monitoreo.js"></script>
</body>
</html>