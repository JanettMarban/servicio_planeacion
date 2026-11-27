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
   LIMPIEZA AUTOMÁTICA DOCENCIA
===================================================== */
$sqlLimpieza = "UPDATE appSIP_docente d 
                LEFT JOIN appSIP_programas p ON d.id = p.docente_id 
                SET d.docencia = 0 
                WHERE p.docente_id IS NULL 
                AND d.docencia = 1";

$conn->query($sqlLimpieza);

/* =====================================================
   ACTUALIZAR ÁREA ACADÉMICA AUTOMÁTICAMENTE
===================================================== */
$sqlArea = "UPDATE appSIP_docente d
JOIN (
    SELECT docente_id, area_academica
    FROM (
        /* 2. Aquí asignamos el número de prioridad basado en la suma total */
        SELECT 
            docente_id, 
            area_academica,
            SUM(total_horas_programa) as total_area,
            ROW_NUMBER() OVER (
                PARTITION BY docente_id 
                ORDER BY SUM(total_horas_programa) DESC, area_academica ASC
            ) AS rn
        FROM (
            /* 1. Primero clasificamos cada programa en su área */
            SELECT 
                p.docente_id,
                p.numero_horas AS total_horas_programa,
                CASE
                    WHEN p.programa_educativo IN ('Licenciatura en Biología', 'Maestría en Ciencias en Biodiversidad y Conservación', 'Maestría en Gestión Ambiental', 'Doctorado en Ciencias en Biodiversidad y Conservación') THEN 'B'
                    WHEN p.programa_educativo IN ('Licenciatura en Minero Metalúrgica', 'Licenciatura en Geología Ambiental', 'Ingeniería de Materiales', 'Maestría en Ciencias de los Materiales', 'Doctorado (Directo) ciencias de los Materiales', 'Doctorado (Tradicional) en Ciencias de los Materiales') THEN 'CTyM'
                    WHEN p.programa_educativo IN ('Licenciatura en Ciencias Computacionales', 'Licenciatura en Ingeniería en Telecomunicaciones', 'Licenciatura en Ingeniería Electrónica', 'Ingeniería en Control Automático y Robótica', 'Maestría en Tecnologías de la Información para la Educación', 'Maestría en Ciencias en Computación Avanzada y Electrónica', 'Maestría en Ciencias en Automatización y Control', 'Maestría en Internet de las Cosas', 'Doctorado en Ciencias en Automatización y Control', 'Doctorado en Ciencias Computacionales') THEN 'CyE'
                    WHEN p.programa_educativo IN ('Licenciatura en Arquitectura', 'Ingeniería Industrial', 'Licenciatura en Ingeniería Civil', 'Maestría en Ciencias en Ingeniería Industrial', 'Doctorado en Ciencias de Ingeniería Industrial', 'Doctorado en Ciencias de Ingeniería con Énfasis en Análisis y Modelación de Sistemas') THEN 'IyA'
                    WHEN p.programa_educativo IN ('Licenciatura en Física y tecnología Avanzada', 'Licenciatura en Matemáticas Aplicadas', 'Maestría en Matemáticas', 'Maestría en Física y Tecnología Avanzada', 'Maestría en Ciencias en Matemáticas y su Didáctica') THEN 'MyF'
                    WHEN p.programa_educativo IN ('Licenciatura en Química', 'Licenciatura en Química de Alimentos', 'Maestría en Química', 'Doctorado en Ciencias Ambientales', 'Doctorado (Directo) ciencias Ambientales', 'Doctorado (Directo) Química', 'Doctorado en Química (Tradicional)') THEN 'Q'
                    ELSE 'DES'
                END AS area_academica
            FROM appSIP_programas p
            JOIN appSIP_docente d2 ON d2.id = p.docente_id
            WHERE d2.docencia = 1 
            AND d2.estado = 1
            AND d2.area_Academica <> 'DES'
            AND d2.puesto = 'PXA'
        ) sub_clasificacion
        GROUP BY docente_id, area_academica
    ) x
    WHERE rn = 1
) t ON d.id = t.docente_id
SET d.area_Academica = t.area_academica
WHERE d.estado = 1 
AND d.docencia = 1
AND d.puesto = 'PXA'";

$conn->query($sqlArea);

/* =====================================================
   CONSULTA PRINCIPAL MEJORADA
===================================================== */
// 1. Inicializamos la cláusula vacía para que por defecto MUESTRE TODO
$whereClause = ""; 

/* roles que restringen la vista */
$areasValidas = ['B', 'CTyM', 'CyE', 'IyA', 'MyF', 'Q', 'DES'];

// 2. Solo aplicamos filtros SI es un Académico con área específica
// Verificamos que empiece con Academico Y que tenga algo después (ej. AcademicoCyE)
if (strpos($rol_u, 'Academico') === 0 && strlen($rol_u) > 9) {
    $areaExtraida = str_replace('Academico', '', $rol_u);

    if (in_array($areaExtraida, $areasValidas)) {
        // En este caso sí restringimos: solo activos y solo de su área
        // $whereClause = " WHERE d.estado = 1 AND TRIM(d.area_Academica) = '$areaExtraida'";
        $whereClause = " WHERE TRIM(d.area_Academica) = '$areaExtraida'";
    }
} 

// 3. Si el rol es Admin, Academico (a secas), Miguelh, etc.
// $whereClause seguirá vacío, por lo que el SELECT traerá a todos (Activos, Retirados, todas las áreas).

/* consulta final */
$query = "SELECT d.*, 
                p.prodep, p.fecha_iniciopro, p.fecha_terminopro, 
                s.catonivel, s.snii, s.fecha_iniciosnii, s.fecha_terminosnii
          FROM appSIP_docente d
          LEFT JOIN appSIP_prodep p ON d.id = p.investigadorp_id
          LEFT JOIN appSIP_snii s ON d.id = s.investigadors_id
          $whereClause
          ORDER BY d.apellido_paterno ASC, d.apellido_materno ASC, d.nombre ASC";;

$resultado = $conn->query($query);

/* =====================================================
   CONTEO TOTAL FILTRADO (Versión recomendada)
===================================================== */
// Aseguramos que haya un espacio antes de concatenar para evitar "FROM appSIP_docenteWHERE..."
$queryCount = "SELECT COUNT(*) as total FROM appSIP_docente d " . $whereClause;
$resCount = $conn->query($queryCount);

if ($resCount) {
    $rowRes = $resCount->fetch_assoc();
    $totalDocentes_count = $rowRes['total'];
} else {
    $totalDocentes_count = 0; // Por si la consulta falla
}?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SIE-ICBI | Consultas</title>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link rel="icon" href="https://cdn-icons-png.flaticon.com/512/2942/2942813.png" type="image/png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.5.0/css/responsive.bootstrap5.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.1/css/buttons.bootstrap5.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/consulta.css">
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
                    <li class="nav-item"><a class="nav-link active" href="consulta.php">Consulta</a></li>
                    <li class="nav-item"><a class="nav-link" href="monitoreo.php" <?php if (strpos($rol_u, 'Academico') === 0 && strlen($rol_u) > 9) echo "hidden"; ?>>Monitoreo</a></li>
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

        <div style="text-align:center;">
            <h2 class="titulo-consultas">
                <span>Bienvenido al Apartado de Consultas</span>
            </h2>
        </div>

        <div class="card shadow-sm p-4 bg-white mb-5 border-0">
            <table id="tablaDinamica" class="table table-striped table-hover dt-responsive nowrap w-100">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>Nombre</th>
                        <th>SNII</th>
                        <th>Final SNII</th>
                        <th>PRODEP</th>
                        <th>Final PRODEP</th>
                        <th>AA</th>
                        <th>Grado</th>
                        <th>Contatación</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($row = $resultado->fetch_assoc()): 
                        $hoy = date('Y-m-d');
                        
                        // --- Determinar clase para SNII (columna "SNII") ---
                        $claseSnii = 'bg-secondary'; // gris por defecto (No)
                        $textoSnii = 'No';
                        if ($row['snii'] == 1) {
                            $textoSnii = 'Si (' . $row['catonivel'] . ')';
                            if (!empty($row['fecha_iniciosnii']) && !empty($row['fecha_terminosnii'])) {
                                if ($row['fecha_iniciosnii'] <= $hoy && $hoy <= $row['fecha_terminosnii']) {
                                    $claseSnii = 'bg-success'; // verde
                                } else {
                                    $claseSnii = 'bg-danger'; // rojo
                                }
                            } else {
                                // Si tiene SNII pero faltan fechas, se considera irregular -> rojo
                                $claseSnii = 'bg-danger';
                            }
                        }
                        
                        // --- Clase para Final SNII ---
                        $claseSniiFin = 'bg-secondary';
                        $textoSniiFin = 'N/A';
                        if ($row['snii'] == 1 && !empty($row['fecha_terminosnii'])) {
                            $textoSniiFin = $row['fecha_terminosnii'];
                            if (!empty($row['fecha_iniciosnii'])) {
                                if ($row['fecha_iniciosnii'] <= $hoy && $hoy <= $row['fecha_terminosnii']) {
                                    $claseSniiFin = 'bg-success';
                                } else {
                                    $claseSniiFin = 'bg-danger';
                                }
                            } else {
                                $claseSniiFin = 'bg-danger'; // falta inicio
                            }
                        }
                        
                        // --- Determinar clase para PRODEP (columna "PRODEP") ---
                        $claseProdep = 'bg-secondary';
                        $textoProdep = 'No';
                        if ($row['prodep'] == 1) {
                            $textoProdep = 'Si';
                            if (!empty($row['fecha_iniciopro']) && !empty($row['fecha_terminopro'])) {
                                if ($row['fecha_iniciopro'] <= $hoy && $hoy <= $row['fecha_terminopro']) {
                                    $claseProdep = 'bg-success';
                                } else {
                                    $claseProdep = 'bg-danger';
                                }
                            } else {
                                $claseProdep = 'bg-danger';
                            }
                        }
                        
                        // --- Clase para Final PRODEP ---
                        $claseProdepFin = 'bg-secondary';
                        $textoProdepFin = 'N/A';
                        if ($row['prodep'] == 1 && !empty($row['fecha_terminopro'])) {
                            $textoProdepFin = $row['fecha_terminopro'];
                            if (!empty($row['fecha_iniciopro'])) {
                                if ($row['fecha_iniciopro'] <= $hoy && $hoy <= $row['fecha_terminopro']) {
                                    $claseProdepFin = 'bg-success';
                                } else {
                                    $claseProdepFin = 'bg-danger';
                                }
                            } else {
                                $claseProdepFin = 'bg-danger';
                            }
                        }
                    ?>
                    <tr>
                        <td><?php echo $row['id']; ?></td>
                        <td><?php echo $row['apellido_paterno'] . ' ' . $row['apellido_materno'] . ' ' . $row['nombre']; ?></td>
                        
                        <td><?php echo ($row['snii'] == 1) ? 'Si (' . $row['catonivel'] . ')' : 'No'; ?></td>
                        <td><span class="badge <?php echo $claseSniiFin; ?>"><?php echo $textoSniiFin; ?></span></td>
                        
                        <td><?php echo ($row['prodep'] == 1) ? 'Si' : 'No'; ?></td>
                        <td><span class="badge <?php echo $claseProdepFin; ?>"><?php echo $textoProdepFin; ?></span></td>
                        
                        <td><?php echo $row['area_Academica']; ?></td>
                        <td><?php echo $row['grado']; ?></td>
                        <td><?php echo $row['puesto']; ?></td>
                        <td>
                            <span class="badge <?php echo ($row['estado'] == 1) ? 'bg-success' : 'bg-danger'; ?>">
                                <?php echo ($row['estado'] == 1) ? 'Laborando' : 'Retirado'; ?>
                            </span>
                        </td>
                        <td>
                            <button class="btn btn-primary btn-sm btn-editar me-1" data-id="<?php echo $row['id']; ?>"><i class="fas fa-edit"></i></button>
                            <button class="btn btn-warning btn-sm btn-programas" data-bs-toggle="modal" data-bs-target="#modalProgramas" title="Editar Programas" data-id="<?php echo $row['id']; ?>" <?php if (strpos($rol_u, 'Academico') === 0 && strlen($rol_u) > 9) echo "hidden"; ?>><i class="fas fa-book"></i></button>
                            <!-- <button class="btn btn-danger btn-sm btn-eliminar" data-id="<?php echo $row['id']; ?>"><i class="fas fa-trash"></i></button> -->
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <footer class="custom-blue text-white text-center py-3 mt-auto">
        <div class="container">
            <small>&copy; 2026 Sistema de Consultas - ICBI. Todos los derechos reservados.</small>
        </div>
    </footer>

    <div class="modal fade" id="modalEditarGeneral" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form action="controlador/editar_datosDocente.php" method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title">Editar Información del Docente</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="id" id="edit_id">
                        
                        <div class="row">
                            <div class="col-md-6">
                                <h6 class="text-primary border-bottom pb-2">Datos Generales</h6>
                                <div class="mb-2"><label>Nombre</label><input type="text" name="nombre" id="edit_nombre" class="form-control" required></div>
                                <div class="row">
                                    <div class="col-md-6 mb-2"><label>A. Paterno</label><input type="text" name="apellido_paterno" id="edit_apellido_paterno" class="form-control" required></div>
                                    <div class="col-md-6 mb-2"><label>A. Materno</label><input type="text" name="apellido_materno" id="edit_apellido_materno" class="form-control" required></div>
                                </div>
                                <div class="mb-2"><label>Fecha Nacimiento</label><input type="date" name="fecha_nacimiento" id="edit_fecha_nacimiento" class="form-control" required></div>
                                <div class="mb-2"><label>RFC</label><input type="text" name="rfc" id="edit_rfc" class="form-control required"></div>
                                <div class="mb-2"><label>No. Empleado</label><input type="number" name="no_empleado" id="edit_no_empleado" class="form-control" required></div>
                                
                                <div class="mb-2"><label>Género</label>
                                    <select name="genero" id="edit_genero" class="form-select">
                                        <option value="H">Masculino</option>
                                        <option value="M">Femenino</option>
                                        <option value="O">Otro</option>
                                    </select>
                                </div>
                                <div class="mb-2">
                                    <label>Área Académica *</label>
                                    <select name="area_Academica" id="edit_area_Academica" class="form-select" required>
                                        <option value="Ninguna">Ninguna ...</option>
                                        <option value="B">Área Académica de Biología</option>
                                        <option value="CTyM">Área Académica de Ciencias de la Tierra y Materiales</option>
                                        <option value="CyE">Área Académica de Computación y Electrónica</option>
                                        <option value="IyA">Área Académica de Ingeniería y Arquitectura</option>
                                        <option value="MyF">Área Académica de Matemáticas y Física</option>
                                        <option value="Q">Área Académica de Química</option>
                                        <option value="DES">Instituto de Ciencias Básicas e Ingeniería</option>
                                    </select>
                                </div>

                                <div class="mb-2">
                                    <label>Cuerpo Académico</label>
                                      <select name="cuerpo_academico" id="edit_cuerpo_academico" class="form-select">
                                    <option value="Ninguna">Ninguna ...</option>
                                    <option value="Arquitectura, tecnología y habitabilidad">Arquitectura, tecnología y habitabilidad</option>
                                    <option value="Biotecnología y microbiología ambientales">Biotecnología y microbiología ambientales</option>
                                    <option value="Ciencia de datos para toma de decisiones">Ciencia de datos para toma de decisiones</option>
                                    <option value="Ciencias ambientales">Ciencias ambientales</option>
                                    <option value="Ciencias de la tierra">Ciencias de la tierra</option>
                                    <option value="Computación inteligente">Computación inteligente</option>
                                    <option value="Configuraciones espaciales en el habitar">Configuraciones espaciales en el habitar</option>
                                    <option value="Conservación biológica">Conservación biológica</option>
                                    <option value="Didáctica de la matemática">Didáctica de la matemática</option>
                                    <option value="Ecología">Ecología</option>
                                    <option value="Electrónica y control">Electrónica y control</option>
                                    <option value="Física - matemática aplicada a la ingeniería">Física - matemática aplicada a la ingeniería</option>
                                    <option value="Gravitación y física matemática">Gravitación y física matemática</option>
                                    <option value="Historia natural">Historia natural</option>
                                    <option value="Ingeniería civil forense">Ingeniería civil forense</option>
                                    <option value="Ingeniería civil sustentable y tecnología de materiales">Ingeniería civil sustentable y tecnología de materiales</option>
                                    <option value="Ingeniería de sistemas organizacionales">Ingeniería de sistemas organizacionales</option>
                                    <option value="Matemáticas aplicadas a biología y ciencias de la computación">Matemáticas aplicadas a biología y ciencias de la computación</option>
                                    <option value="Materiales avanzados">Materiales avanzados</option>
                                    <option value="Materiales poliméricos y nanoestructurados">Materiales poliméricos y nanoestructurados</option>
                                    <option value="Metalúrgia">Metalúrgia</option>
                                    <option value="Procesos químicos y físicos del estado sólido">Procesos químicos y físicos del estado sólido</option>
                                    <option value="Propiedades y funcionalidad de alimentos">Propiedades y funcionalidad de alimentos</option>
                                    <option value="Química analítica y química física ">Química analítica y química física de soluciones y superficies</option>
                                    <option value="Química aplicada a sistemas teórico-experimental">Química aplicada a sistemas teórico-experimental</option>
                                    <option value="Química básica">Química básica</option>
                                    <option value="Química en alimentos">Química en alimentos</option>
                                    <option value="Química inorgánica experimental y computacional">Química inorgánica experimental y computacional</option>
                                    <option value="Sistemas dinámicos">Sistemas dinámicos</option>
                                    <option value="Sistemas ópticos y electrónicos">Sistemas ópticos y electrónicos</option>
                                    <option value="Sistemática y biogeografía">Sistemática y biogeografía</option>
                                    <option value="Tecnologías avanzadas en ingeniería">Tecnologías avanzadas en ingeniería</option>
                                    <option value="Uso, manejo y conservación de la biodiversidad">Uso, manejo y conservación de la biodiversidad</option>
                                    </select>                                      
                                </div>

                                <div class="mb-2">
                                    <label>Línea de Investigación</label>
                                    <select name="linea_investigacion" id="edit_linea_investigacion" class="form-select">
                                        <option value="Ninguna">Ninguna ...</option>
                                        <option value="Análisis, diseño y optimización de sistemas sociotécnicos">Análisis, diseño y optimización de sistemas sociotécnicos</option>
                                        <option value="Arquitectura administración y conservación">Arquitectura administración y conservación</option>
                                        <option value="Automatización y optimización de sistemas de manufactura">Automatización y optimización de sistemas de manufactura</option>
                                        <option value="biología y sociedad">biología y sociedad</option>
                                        <option value="Bromatología, funcionalidad y aspectos sensoriales de los alimentos">Bromatología, funcionalidad y aspectos sensoriales de los alimentos</option>
                                        <option value="Conservación de especies y ecosistemas">Conservación de especies y ecosistemas</option>
                                        <option value="Construcción sostenible y tecnología de materiales">Construcción sostenible y tecnología de materiales</option>
                                        <option value="Diseño y caracterización de dispositivos ópticos y electrónicos">Diseño y caracterización de dispositivos ópticos y electrónicos</option>
                                        <option value="Diseño y desarrollo de metodologías de análisis químico ">Diseño y desarrollo de metodologías de análisis químico teórico-experimental</option>
                                        <option value="Ecología aplicada a la conservación biológica">Ecología aplicada a la conservación biológica</option>
                                        <option value="Estudio de estructura molecular y electrónica de compuestos químicos">Estudio de estructura molecular y electrónica de compuestos químicos</option>
                                        <option value="Estudio y desarrollo de métodos analíticos y de separación">Estudio y desarrollo de métodos analíticos y de separación</option>
                                        <option value="Estudios de los productos naturales">Estudios de los productos naturales</option>
                                        <option value="Evaluación y remediación de sistemas acuáticos, terrestres y atmosféricos">Evaluación y remediación de sistemas acuáticos, terrestres y atmosféricos</option>
                                        <option value="Filogenia, taxonomía, patrones espaciales y temporales de la biodiversidad">Filogenia, taxonomía, patrones espaciales y temporales de la biodiversidad</option>
                                        <option value="Física - matemática de procesos clásicos y cuánticos">Física - matemática de procesos clásicos y cuánticos</option>
                                        <option value="Física teórica y computacional de sistemas ">Física teórica y computacional de sistemas gravitacionales y nucleares</option>
                                        <option value="Geodinámica">Geodinámica</option>
                                        <option value="Geología ambiental">Geología ambiental</option>
                                        <option value="Geoquímica y paleoambiente">Geoquímica y paleoambiente</option>
                                        <option value="Helmintos, bioindicadores, impacto ambiental y salud">Helmintos, bioindicadores, impacto ambiental y salud</option>
                                        <option value="Impacto y evaluación de la contaminación ambiental">Impacto y evaluación de la contaminación ambiental</option>
                                        <option value="Innovación en robótica, automatización y control automático para sistemas dinámicos y procesos industriales">Innovación en robótica, automatización y control automático para sistemas dinámicos y procesos industriales</option>
                                        <option value="Innovación y desarrollo tecnológico">Innovación y desarrollo tecnológico</option>
                                        <option value="Inteligencia computacional para el análisis y simulación ">Inteligencia computacional para el análisis y simulación de sistemas complejos</option>
                                        <option value="Mitigación de riesgos en ingeniería civil">Mitigación de riesgos en ingeniería civil</option>
                                        <option value="Modelación matemática">Modelación matemática</option>
                                        <option value="Modelos matemáticos y computacionales aplicados a la ingeniería">Modelos matemáticos y computacionales aplicados a la ingeniería</option>
                                        <option value="Morfologías del hábitat en las ciudades">Morfologías del hábitat en las ciudades</option>
                                        <option value="Paleontología y paleobiología">Paleontología y paleobiología</option>
                                        <option value="Plantas y hongos: biodiversidad, fisiología, cultivo y potencial de uso">Plantas y hongos: biodiversidad, fisiología, cultivo y potencial de uso</option>
                                        <option value="Procesamiento de minerales para el desarrollo de materiales avanzados">Procesamiento de minerales para el desarrollo de materiales avanzados</option>
                                        <option value="Procesos de metalurgia extractiva">Procesos de metalurgia extractiva</option>
                                        <option value="Procesos electroquímicos">Procesos electroquímicos</option>
                                        <option value="Química de compuestos inorgánicos covalentes y de coordinación">Química de compuestos inorgánicos covalentes y de coordinación</option>
                                        <option value="Química de elementos transicionales">Química de elementos transicionales</option>
                                        <option value="Química física teórica y experimental de soluciones y superficies">Química física teórica y experimental de soluciones y superficies</option>
                                        <option value="Química organometálica y catálisis">Química organometálica y catálisis</option>
                                        <option value="Resolución de problemas y epistemología de las ideas germinales">Resolución de problemas y epistemología de las ideas germinales</option>
                                        <option value="Seguridad alimentaria">Seguridad alimentaria</option>
                                        <option value="Sistemas dinámicos con aplicaciones en topología, ecuaciones diferenciales">Sistemas dinámicos con aplicaciones en topología, ecuaciones diferenciales, estadística y neurociencias</option>
                                        <option value="Síntesis de compuestos orgánicos">Síntesis de compuestos orgánicos</option>
                                        <option value="Síntesis, caracterización y aplicación de polímeros y nanomateriales">Síntesis, caracterización y aplicación de polímeros y nanomateriales</option>
                                        <option value="Sólidos particulados">Sólidos particulados</option>
                                        <option value="Tratamiento y tecnologías ambientales">Tratamiento y tecnologías ambientales</option>
                                        <option value="Técnicas inteligentes y analíticas para la toma de decisiones">Técnicas inteligentes y analíticas para la toma de decisiones</option>
                                    </select>
                                </div>

                                <div class="mb-2">
                                    <label>Grupo de Investigación</label>
                                    <select name="grupo_investigacion" id="edit_grupo_investigacion" class="form-select">
                                        <option value="Ninguno">Ninguno ...</option>
                                        <option value="Análisis Cuántico y Estadístico de Sistemas Físicos">Análisis Cuántico y Estadístico de Sistemas Físicos</option>
                                        <option value="Arquitectura y Estudios Urbanos">Arquitectura y Estudios Urbanos</option>
                                        <option value="Computación para la Innovación en Ambientes Educativos">Computación para la Innovación en Ambientes Educativos</option>
                                        <option value="Estudios Empresariales u Organizacionales Transdiciplinarios y Sistématicos">Estudios Empresariales u Organizacionales Transdiciplinarios y Sistématicos</option>
                                        <option value="Gestión de Recursos Naturales para la Sostenibilidad">Gestión de Recursos Naturales para la Sostenibilidad</option>
                                        <option value="Materiales Funcionales, Sistemas Dinámicos">Materiales Funcionales, Sistemas Dinámicos</option>
                                        <option value="Tecnología de Gráficos Avanzados para Entornos Educativos">Tecnología de Gráficos Avanzados para Entornos Educativos</option>
                                    </select>
                                </div>
                                <div class="mb-2">
                                    <label>Grado *</label>
                                    <select name="grado" id="edit_grado" class="form-select" required>
                                        <option value="Licenciatura">Licenciatura</option>
                                        <option value="Maestría">Maestría</option>
                                        <option value="Doctorado">Doctorado</option>
                                        <option value="Especialidad">Especialidad</option>
                                    </select>
                                </div>
                                <div class="mb-2">
                                    <label>Tipo de Contratación *</label>
                                    <select name="puesto" id="edit_puesto" class="form-select" required>
                                        <option value="Investigador por México">Investigador(a) por México</option>
                                        <option value="Postdoctorado">Postdoctorado</option>
                                        <option value="PMT">PMT</option>
                                        <option value="PTC">PTC</option>
                                        <option value="PXA">PXA</option>
                                        <option value="TDAATC">TDAATC</option>
                                        <option value="TDABTC">TDABTC</option>
                                        <option value="TDACTC">TDACTC</option>
                                        <option value="TDAMT">TDAMT</option>
                                        <option value="TDTATC">TDTATC</option>
                                        <option value="TDTBTC">TDTBTC</option>
                                        <option value="TDTCTC">TDTCTC</option>
                                    </select>
                                </div>
                                <div class="mb-2"><label>Fecha Ingreso</label><input type="date" name="fecha_ingreso" id="edit_fecha_ingreso" class="form-control" required></div>
                                <div class="mb-2"><label>Estado</label>
                                    <select name="estado" id="edit_estado" class="form-select">
                                        <option value="Activo">Activo</option>
                                        <option value="Inactivo">Inactivo</option>
                                    </select>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <h6 class="text-primary border-bottom pb-2">PRODEP</h6>
                                <div class="form-check form-switch mb-2">
                                    <input class="form-check-input" type="checkbox" name="prodep" id="edit_prodep">
                                    <label class="form-check-label">¿Cuenta con PRODEP?</label>
                                </div>
                                <div class="row mb-3" id="container_prodep">
                                    <div class="col-6">
                                        <label>Inicio</label>
                                        <input type="date" name="fecha_iniciopro" id="edit_fecha_iniciopro" class="form-control" required disabled>
                                    </div>
                                    <div class="col-6">
                                        <label>Término</label>
                                        <input type="date" name="fecha_terminopro" id="edit_fecha_terminopro" class="form-control" required disabled>
                                    </div>
                                </div>

                                <h6 class="text-primary border-bottom pb-2">SNII</h6>
                                <div class="form-check form-switch mb-2">
                                    <input class="form-check-input" type="checkbox" name="snii" id="edit_snii">
                                    <label class="form-check-label">¿Cuenta con SNII?</label>
                                </div>
                                <div id="container_snii">
                                    <div class="mb-2">
                                        <label>Nivel</label>
                                        <select name="catonivel" id="edit_catonivel" class="form-select" required disabled>
                                            <option value="">Seleccione un nivel...</option>
                                            <option value="1">I</option>
                                            <option value="2">II</option>
                                            <option value="3">III</option>
                                            <option value="EMERITO">EMÉRITO</option>
                                            <option value="C">C</option>
                                        </select>
                                    </div>
                                    <div class="row">
                                        <div class="col-6">
                                            <label>Inicio</label>
                                            <input type="date" name="fecha_iniciosnii" id="edit_fecha_iniciosnii" class="form-control" required disabled>
                                        </div>
                                        <div class="col-6">
                                            <label>Término</label>
                                            <input type="date" name="fecha_terminosnii" id="edit_fecha_terminosnii" class="form-control" required disabled>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Guardar Cambios</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    

    <div class="modal fade" id="modalProgramas" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-warning">
                    <h5 class="modal-title">Programas del docente</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3 px-1">
                        <div class="d-flex align-items-center">
                            <strong class="me-2">Docente:</strong>
                            <span id="nombreDocenteModal" class="text-secondary"></span>
                        </div>
                    </div>
                    <div class="form-check form-switch mb-4">
                        <input class="form-check-input" type="checkbox" id="switchClase">
                        <label class="form-check-label" for="switchClase">¿El docente imparte clase?</label>
                        <small class="text-muted d-block">Desactivar esta opción elimina todos los programas asociados.</small>
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-md-5">
                            <label>Programa Educativo</label>
                            <select id="selectPrograma" class="form-control">
                                <option value="">Seleccione...</option>

                                <optgroup label="Licenciatura">
                                    <option class="opt-prog">Licenciatura en Arquitectura</option>
                                    <option class="opt-prog">Ingeniería Industrial</option>
                                    <option class="opt-prog">Licenciatura en Ingeniería Civil</option>
                                    <option class="opt-prog">Licenciatura en Ciencias Computacionales</option>
                                    <option class="opt-prog">Licenciatura en Biología</option>
                                    <option class="opt-prog">Licenciatura en Minero Metalúrgica</option>
                                    <option class="opt-prog">Licenciatura en Geología Ambiental</option>
                                    <option class="opt-prog">Licenciatura en Ingeniería en Telecomunicaciones</option>
                                    <option class="opt-prog">Licenciatura en Química</option>
                                    <option class="opt-prog">Licenciatura en Química de Alimentos</option>
                                    <option class="opt-prog">Ingeniería de Materiales</option>
                                    <option class="opt-prog">Licenciatura en Física y tecnología Avanzada</option>
                                    <option class="opt-prog">Licenciatura en Ingeniería Electrónica</option>
                                    <option class="opt-prog">Licenciatura en Matemáticas Aplicadas</option>
                                    <option class="opt-prog">Ingeniería en Control Automático y Robótica</option>
                                </optgroup>

                                <optgroup label="Maestría">
                                    <option class="opt-prog">Maestría en Tecnologías de la Información para la Educación</option>
                                    <option class="opt-prog">Maestría en Matemáticas</option>
                                    <option class="opt-prog">Maestría en Física y Tecnología Avanzada</option>
                                    <option class="opt-prog">Maestría en Ciencias en Computación Avanzada y Electrónica</option>
                                    <option class="opt-prog">Maestría en Ciencias en Automatización y Control</option>
                                    <option class="opt-prog">Maestría en Ciencias en Ingeniería Industrial</option>
                                    <option class="opt-prog">Maestría en Internet de las Cosas</option>
                                    <option class="opt-prog">Maestría en Ciencias de los Materiales</option>
                                    <option class="opt-prog">Maestría en Ciencias en Biodiversidad y Conservación</option>
                                    <option class="opt-prog">Maestría en Gestión Ambiental</option>
                                    <option class="opt-prog">Maestría en Ciencias en Matemáticas y su Didáctica</option>
                                    <option class="opt-prog">Maestría en Química</option>
                                </optgroup>
                                <optgroup label="Doctorado">
                                    <option class="opt-prog">Doctorado en Ciencias en Automatización y Control</option>
                                    <option class="opt-prog">Doctorado en Ciencias de Ingeniería Industrial</option>
                                    <option class="opt-prog">Doctorado en Ciencias Computacionales</option>
                                    <option class="opt-prog">Doctorado en Ciencias de Ingeniería con Énfasis en Análisis y Modelación de Sistemas</option>
                                    <option class="opt-prog">Doctorado en Ciencias Ambientales</option>
                                    <option class="opt-prog">Doctorado (Directo) Química</option>
                                    <option class="opt-prog">Doctorado (Directo) ciencias Ambientales</option>
                                    <option class="opt-prog">Doctorado (Directo) ciencias de los Materiales</option>
                                    <option class="opt-prog">Doctorado en Ciencias en Biodiversidad y Conservación</option>
                                    <option class="opt-prog">Doctorado (Tradicional) en Ciencias de los Materiales</option>
                                    <option class="opt-prog">Doctorado en Química (Tradicional)</option>
                                </optgroup>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label>Número de horas</label>
                            <input type="number" id="inputHoras" class="form-control">
                        </div>
                        <div class="col-md-3 d-flex align-items-end">
                            <button id="btnAgregar" class="btn btn-success w-100">Agregar</button>
                        </div>
                    </div>

                    <table id="tablaProgramas" class="table table-bordered table-sm">
                        <thead>
                            <tr>
                                <th>Programa Educativo</th>
                                <th>Horas</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalEditarPrograma" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">Editar Registro de Clase</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="fw-bold mb-1">Programa Educativo</label>
                        <select id="editNombreProg" class="form-control" style="width: 100%;">
                            <optgroup label="Licenciatura">
                                <option>Licenciatura en Arquitectura</option>
                                <option>Ingeniería Industrial</option>
                                <option>Licenciatura en Ingeniería Civil</option>
                                <option>Licenciatura en Ciencias Computacionales</option>
                                <option>Licenciatura en Biología</option>
                                <option>Licenciatura en Minero Metalúrgica</option>
                                <option>Licenciatura en Geología Ambiental</option>
                                <option>Licenciatura en Ingeniería en Telecomunicaciones</option>
                                <option>Licenciatura en Química</option>
                                <option>Licenciatura en Química de Alimentos</option>
                                <option>Ingeniería de Materiales</option>
                                <option>Licenciatura en Física y tecnología Avanzada</option>
                                <option>Licenciatura en Ingeniería Electrónica</option>
                                <option>Licenciatura en Matemáticas Aplicadas</option>
                                <option>Ingeniería en Control Automático y Robótica</option>
                            </optgroup>
                            <optgroup label="Maestría">
                                <option>Maestría en Tecnologías de la Información para la Educación</option>
                                <option>Maestría en Matemáticas</option>
                                <option>Maestría en Física y Tecnología Avanzada</option>
                                <option>Maestría en Ciencias en Computación Avanzada y Electrónica</option>
                                <option>Maestría en Ciencias en Automatización y Control</option>
                                <option>Maestría en Ciencias en Ingeniería Industrial</option>
                                <option>Maestría en Internet de las Cosas</option>
                                <option>Maestría en Ciencias de los Materiales</option>
                                <option>Maestría en Ciencias en Biodiversidad y Conservación</option>
                                <option>Maestría en Gestión Ambiental</option>
                                <option>Maestría en Ciencias en Matemáticas y su Didáctica</option>
                                <option>Maestría en Química</option>
                            </optgroup>
                            <optgroup label="Doctorado">
                                <option>Doctorado en Ciencias en Automatización y Control</option>
                                <option>Doctorado en Ciencias de Ingeniería Industrial</option>
                                <option>Doctorado en Ciencias Computacionales</option>
                                <option>Doctorado en Ciencias de Ingeniería con Énfasis en Análisis y Modelación de Sistemas</option>
                                <option>Doctorado en Ciencias Ambientales</option>
                                <option>Doctorado (Directo) Química</option>
                                <option>Doctorado (Directo) ciencias Ambientales</option>
                                <option>Doctorado (Directo) ciencias de los Materiales</option>
                                <option>Doctorado en Ciencias en Biodiversidad y Conservación</option>
                                <option>Doctorado (Tradicional) en Ciencias de los Materiales</option>
                                <option>Doctorado en Química (Tradicional)</option>
                            </optgroup>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="fw-bold mb-1">Número de horas</label>
                        <input type="number" id="editHorasProg" class="form-control" placeholder="Ej. 40">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-primary" id="btnGuardarEdicion">Guardar Cambios</button>
                </div>
            </div>
        </div>
    </div>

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
    <script src="js/consulta.js"></script>
</body>
</html>