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
    <title>SIE-ICBI | Home</title>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link rel="icon" href="https://cdn-icons-png.flaticon.com/512/2942/2942813.png" type="image/png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/home.css">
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
                    <li class="nav-item"><a class="nav-link active" href="home.php">Home</a></li>
                    <li class="nav-item"><a class="nav-link" href="registrar.php">Registrar</a></li>
                    <li class="nav-item"><a class="nav-link" href="consulta.php">Consulta</a></li>
                    <li class="nav-item"><a class="nav-link" href="monitoreo.php" <?php if (strpos($rol_u, 'Academico') === 0 && strlen($rol_u) > 9) echo "hidden"; ?>>Monitoreo</a></li>
                    <li class="nav-item"><a class="nav-link" href="estadistica.php" <?php if (strpos($rol_u, 'Academico') === 0 && strlen($rol_u) > 9) echo "hidden"; ?>>Estadística</a></li>
                    <li class="nav-item"><a class="nav-link" href="911.php" <?php if (strpos($rol_u, 'Academico') === 0 && strlen($rol_u) > 9) echo "hidden"; ?>>911</a></li>
                    <li class="nav-item"><a class="nav-link" href="usuarios.php" <?php if (strpos($rol_u, 'Academico') === 0 && strlen($rol_u) > 9) echo "hidden"; ?>>Usuarios<a></li>
                    <li class="nav-item"><a class="nav-link text-warning" href="controlador/cerrar_sesion.php">Salir</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-5 text-center">
        <h1 class="display-4 fw-bold text-primary mb-2">
            Sistema de Información Ejecutiva del <br> ICBI <span id="year-span"></span>
        </h1>
        <p class="lead text-muted mb-4">Bienvenido a la plataforma integral para la gestión académica del Instituto de Ciencias Básicas e Ingeniería.</p>

        <div class="alert alert-light border shadow-sm mb-5 d-inline-block px-4">
            <i class="fas fa-user-circle me-2 text-success"></i><strong>Bienvenido(a),</strong> <?php echo $_SESSION["usuario"]; ?>
        </div>

        <div class="row g-4 justify-content-center">
            <div class="col-md-5">
                <div class="card p-3 border-0 shadow-sm h-100">
                    <div id="carouselICBI" class="carousel slide carousel-fade mb-3" data-bs-ride="carousel">
                        <div class="carousel-indicators">
                            <button type="button" data-bs-target="#carouselICBI" data-bs-slide-to="0" class="active"></button>
                            <button type="button" data-bs-target="#carouselICBI" data-bs-slide-to="1"></button>
                            <button type="button" data-bs-target="#carouselICBI" data-bs-slide-to="2"></button>
                        </div>
                        <div class="carousel-inner rounded">
                            <div class="carousel-item active" data-bs-interval="4000">
                                <img src="img/image.png" class="d-block w-100" alt="Instalaciones 1">
                            </div>
                            <div class="carousel-item" data-bs-interval="4000">
                                <img src="img/image2.png" class="d-block w-100" alt="Instalaciones 2">
                            </div>
                            <div class="carousel-item" data-bs-interval="4000">
                                <img src="img/image3.png" class="d-block w-100" alt="Instalaciones 3">
                            </div>
                        </div>
                        <button class="carousel-control-prev" type="button" data-bs-target="#carouselICBI" data-bs-slide="prev">
                            <span class="carousel-control-prev-icon"></span>
                        </button>
                        <button class="carousel-control-next" type="button" data-bs-target="#carouselICBI" data-bs-slide="next">
                            <span class="carousel-control-next-icon"></span>
                        </button>
                    </div>

                    <p class="mt-3 text-secondary">Plataforma desarrollada para optimizar los procesos administrativos y académicos del instituto.</p>
                    <div class="d-grid gap-2">
                        <a href="registrar.php" class="btn btn-primary"><i class="fas fa-user-plus me-2"></i>Registrar Nuevo Docente</a>
                        <a href="consulta.php" class="btn btn-outline-primary"><i class="fas fa-search me-2"></i>Consultar Docentes</a>
                        <a href="estadistica.php" class="btn btn-outline-primary" <?php if (strpos($rol_u, 'Academico') === 0 && strlen($rol_u) > 9) echo "hidden"; ?>><i class="fas fa-chart-line me-2"></i>Estadística</a>
                        <a href="http://200.57.48.130/ICBI/" target="_blank" class="btn btn-secondary"><i class="fas fa-external-link-alt me-2"></i>Intranet ICBI</a>
                    </div>
                </div>
            </div>

            <div class="col-md-5">
                <div class="card p-4 border-0 shadow-sm h-100">
                    <div class="header-funcionalidades">
                        <h3 class="mb-0 fs-5"><i class="fas fa-info-circle me-2"></i>Funcionalidades del Sistema</h3>
                    </div>
                    <p class="text-muted mb-4 mt-3">Esta herramienta permite administrar y consultar información sobre:</p>
                    
                    <div class="d-flex flex-column gap-3 text-start">
                        <div class="d-flex align-items-center funcionalidad-item">
                            <div class="icon-circle me-3"><i class="fas fa-id-badge"></i></div>
                            <div><h5 class="mb-0">Perfiles de Docentes</h5><small>Gestión completa de datos de investigadores</small></div>
                        </div>
                        <div class="d-flex align-items-center funcionalidad-item">
                            <div class="icon-circle me-3"><i class="fas fa-book-reader"></i></div>
                            <div><h5 class="mb-0">Programas Educativos</h5><small>Asignación y control de horas académicas</small></div>
                        </div>
                        <div class="d-flex align-items-center funcionalidad-item">
                            <div class="icon-circle me-3"><i class="fas fa-medal"></i></div>
                            <div><h5 class="mb-0">Reconocimientos</h5><small>Seguimiento de SNI y PRODEP</small></div>
                        </div>
                        <div class="d-flex align-items-center funcionalidad-item">
                            <div class="icon-circle me-3"><i class="fas fa-chart-pie"></i></div>
                            <div><h5 class="mb-0">Estadísticas Académicas</h5><small>Reportes y análisis de datos</small></div>
                        </div>
                    </div>
                </div>
            </div>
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

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/home.js"></script>
</body>
</html>