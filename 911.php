<?php
    use PhpOffice\PhpSpreadsheet\Spreadsheet;
    use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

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
    require_once 'infraestructura_campos.php';

    function mostrarReporte($conn, $sql, $titulo, $info) {
        echo '<div class="card shadow-sm mb-4"><div class="card-body position-relative">';
        
        echo '
        <div class="d-flex justify-content-between align-items-start">
            <h5 class="card-title text-primary mb-3">' . htmlspecialchars($titulo) . '</h5>
            <div class="info-icon" data-bs-toggle="tooltip" title="' . htmlspecialchars($info) . '">
                ?
            </div>
        </div>';
        
        $result = $conn->query($sql);

        if ($result && $result->num_rows > 0) {
            echo '<div class="table-responsive"><table class="table table-striped table-hover">';
            echo '<thead class="table-primary"><tr>';

            foreach ($result->fetch_fields() as $field) {
                echo '<th>' . htmlspecialchars($field->name) . '</th>';
            }

            echo '</tr></thead><tbody>';

            while ($row = $result->fetch_assoc()) {
                $isTotal = in_array('Total', $row);
                echo $isTotal ? '<tr class="table-info fw-bold">' : '<tr>';

                foreach ($row as $cell) {
                    echo '<td>' . htmlspecialchars($cell ?? '') . '</td>';
                }

                echo '</tr>';
            }

            echo '</tbody></table></div>';
        } else {
            echo '<p class="text-muted">No se encontraron resultados.</p>';
        }

        echo '</div></div>';
    }

    // --- TUS CONSULTAS SQL ---
    $sql1 = "SELECT COUNT(CASE WHEN genero = 'H' THEN 1 END) AS hombres, COUNT(CASE WHEN genero = 'M' THEN 1 END) AS mujeres, COUNT(*) AS total FROM appSIP_docente WHERE estado = 1 AND puesto NOT IN ('Investigador por México', 'Postdoctorado', 'PXA');";
    $sql2 = "SELECT COALESCE(grado, 'Total') AS nivel, COUNT(CASE WHEN genero = 'H' THEN 1 END) AS Hombres, COUNT(CASE WHEN genero = 'M' THEN 1 END) AS Mujeres, COUNT(*) AS Total FROM appSIP_docente WHERE estado = 1 AND puesto NOT IN ('Investigador por México', 'Postdoctorado') GROUP BY grado WITH ROLLUP;";
    $sql3 = "
    WITH DocentesClasificados AS (
        SELECT genero,
            CASE
                WHEN SUBSTRING(puesto,1,3) = 'PXA' THEN 'PXA'
                WHEN SUBSTRING(puesto,1,3) = 'PTC' THEN 'PTC'
            END AS dedicacion
        FROM appSIP_docente
        WHERE estado = 1
        AND puesto NOT IN ('Investigador por México', 'Postdoctorado')
        AND SUBSTRING(puesto,1,3) IN ('PXA','PTC')
    )

    SELECT COALESCE(dedicacion,'Total') AS 'Personal por Tiempo de Dedicación',
        COUNT(CASE WHEN genero='H' THEN 1 END) AS hombres,
        COUNT(CASE WHEN genero='M' THEN 1 END) AS mujeres,
        COUNT(*) AS total
    FROM DocentesClasificados
    GROUP BY dedicacion WITH ROLLUP;
    ";
    $sql4 = "
    WITH HorasPorDocentePXA AS (
        SELECT d.genero,
            CASE
                WHEN SUM(p.numero_horas) BETWEEN 1 AND 4 THEN '01. 1 a 4'
                WHEN SUM(p.numero_horas) BETWEEN 5 AND 8 THEN '02. 5 a 8'
                WHEN SUM(p.numero_horas) BETWEEN 9 AND 12 THEN '03. 9 a 12'
                WHEN SUM(p.numero_horas) BETWEEN 13 AND 16 THEN '04. 13 a 16'
                WHEN SUM(p.numero_horas) BETWEEN 17 AND 20 THEN '05. 17 a 20'
                ELSE '06. Más de 20'
            END AS rango_horas
        FROM appSIP_docente d
        JOIN appSIP_programas p ON d.id = p.docente_id
        WHERE SUBSTRING(d.puesto,1,3)='PXA'
        AND d.estado=1
        GROUP BY d.id,d.genero
        HAVING SUM(p.numero_horas) > 0
    )

    SELECT COALESCE(rango_horas,'Total') AS 'PXA | Horas por semana',
        COUNT(CASE WHEN genero='H' THEN 1 END) AS hombres,
        COUNT(CASE WHEN genero='M' THEN 1 END) AS mujeres,
        COUNT(*) AS total
    FROM HorasPorDocentePXA
    GROUP BY rango_horas WITH ROLLUP;
    ";
    $sql_pxa_sin_programa = "SELECT d.id, d.nombre, d.apellido_paterno, d.puesto, d.area_academica FROM appSIP_docente AS d LEFT JOIN appSIP_programas AS p ON d.id = p.docente_id WHERE SUBSTRING(d.puesto, 1, 3) = 'PXA' AND d.estado = 1 AND p.docente_id IS NULL;";
    $sql5 = "
    WITH DocentesCategorizados AS (
        SELECT SUBSTRING(puesto,1,3) AS Personal,
            grado
        FROM appSIP_docente
        WHERE estado = 1
        AND SUBSTRING(puesto,1,3) IN ('PXA','PTC')
    )

    SELECT IFNULL(Personal,'Total') AS Personal,
        SUM(CASE WHEN grado='Licenciatura' THEN 1 ELSE 0 END) AS Licenciatura,
        SUM(CASE WHEN grado='Especialidad' THEN 1 ELSE 0 END) AS Especialidad,
        SUM(CASE WHEN grado='Maestria' THEN 1 ELSE 0 END) AS Maestria,
        SUM(CASE WHEN grado='Doctorado' THEN 1 ELSE 0 END) AS Doctorado,
        COUNT(*) AS total
    FROM DocentesCategorizados
    GROUP BY Personal WITH ROLLUP;
    ";
    $sql6_lic = "
    SELECT COALESCE(d.grado,'Total') AS 'NIVEL DE ESTUDIOS',
        COUNT(DISTINCT CASE WHEN d.genero='H' THEN d.id END) AS Hombres,
        COUNT(DISTINCT CASE WHEN d.genero='M' THEN d.id END) AS Mujeres,
        COUNT(DISTINCT d.id) AS Total
    FROM appSIP_docente d
    WHERE d.estado = 1
    AND EXISTS (
        SELECT 1
        FROM appSIP_programas p
        WHERE p.docente_id = d.id
            AND (
                p.programa_educativo LIKE 'Licenciatura%'
                OR p.programa_educativo LIKE 'Ingenier%'
            )
    )
    GROUP BY d.grado WITH ROLLUP;
    ";
    $sql6_pos = "
    SELECT COALESCE(d.grado,'Total') AS 'NIVEL DE ESTUDIOS',
        COUNT(DISTINCT CASE WHEN d.genero='H' THEN d.id END) AS Hombres,
        COUNT(DISTINCT CASE WHEN d.genero='M' THEN d.id END) AS Mujeres,
        COUNT(DISTINCT d.id) AS Total
    FROM appSIP_docente d
    WHERE d.estado = 1
    AND EXISTS (
        SELECT 1
        FROM appSIP_programas p
        WHERE p.docente_id = d.id
            AND (
                p.programa_educativo LIKE 'Maestr%'
                OR p.programa_educativo LIKE 'Doctorado%'
            )
    )
    GROUP BY d.grado WITH ROLLUP;
    ";
    $sql7 = "
    WITH DocentesEdad AS (
        SELECT genero,
            CASE
                WHEN TIMESTAMPDIFF(YEAR, fecha_nacimiento, CURDATE()) < 20 THEN '01. Menos de 20 años'
                WHEN TIMESTAMPDIFF(YEAR, fecha_nacimiento, CURDATE()) BETWEEN 20 AND 24 THEN '02. De 20 a 24'
                WHEN TIMESTAMPDIFF(YEAR, fecha_nacimiento, CURDATE()) BETWEEN 25 AND 29 THEN '03. De 25 a 29'
                WHEN TIMESTAMPDIFF(YEAR, fecha_nacimiento, CURDATE()) BETWEEN 30 AND 34 THEN '04. De 30 a 34'
                WHEN TIMESTAMPDIFF(YEAR, fecha_nacimiento, CURDATE()) BETWEEN 35 AND 39 THEN '05. De 35 a 39'
                WHEN TIMESTAMPDIFF(YEAR, fecha_nacimiento, CURDATE()) BETWEEN 40 AND 44 THEN '06. De 40 a 44'
                WHEN TIMESTAMPDIFF(YEAR, fecha_nacimiento, CURDATE()) BETWEEN 45 AND 49 THEN '07. De 45 a 49'
                WHEN TIMESTAMPDIFF(YEAR, fecha_nacimiento, CURDATE()) BETWEEN 50 AND 54 THEN '08. De 50 a 54'
                WHEN TIMESTAMPDIFF(YEAR, fecha_nacimiento, CURDATE()) BETWEEN 55 AND 59 THEN '09. De 55 a 59'
                WHEN TIMESTAMPDIFF(YEAR, fecha_nacimiento, CURDATE()) BETWEEN 60 AND 64 THEN '10. De 60 a 64'
                ELSE '11. De 65 años o más'
            END AS grupo_edad
        FROM appSIP_docente
        WHERE estado = 1
        AND puesto NOT IN ('Investigador por México','Postdoctorado')
    )

    SELECT COALESCE(grupo_edad,'Total') AS 'Grupos de Edad',
        COUNT(CASE WHEN genero='H' THEN 1 END) AS Hombres,
        COUNT(CASE WHEN genero='M' THEN 1 END) AS Mujeres,
        COUNT(*) AS Total
    FROM DocentesEdad
    GROUP BY grupo_edad WITH ROLLUP;
    ";

    // --- Grupos de Edad, solo personal PTC ---
    $sql7_ptc = "
    WITH DocentesEdadPTC AS (
        SELECT genero,
            CASE
                WHEN TIMESTAMPDIFF(YEAR, fecha_nacimiento, CURDATE()) < 20 THEN '01. Menos de 20 años'
                WHEN TIMESTAMPDIFF(YEAR, fecha_nacimiento, CURDATE()) BETWEEN 20 AND 24 THEN '02. De 20 a 24'
                WHEN TIMESTAMPDIFF(YEAR, fecha_nacimiento, CURDATE()) BETWEEN 25 AND 29 THEN '03. De 25 a 29'
                WHEN TIMESTAMPDIFF(YEAR, fecha_nacimiento, CURDATE()) BETWEEN 30 AND 34 THEN '04. De 30 a 34'
                WHEN TIMESTAMPDIFF(YEAR, fecha_nacimiento, CURDATE()) BETWEEN 35 AND 39 THEN '05. De 35 a 39'
                WHEN TIMESTAMPDIFF(YEAR, fecha_nacimiento, CURDATE()) BETWEEN 40 AND 44 THEN '06. De 40 a 44'
                WHEN TIMESTAMPDIFF(YEAR, fecha_nacimiento, CURDATE()) BETWEEN 45 AND 49 THEN '07. De 45 a 49'
                WHEN TIMESTAMPDIFF(YEAR, fecha_nacimiento, CURDATE()) BETWEEN 50 AND 54 THEN '08. De 50 a 54'
                WHEN TIMESTAMPDIFF(YEAR, fecha_nacimiento, CURDATE()) BETWEEN 55 AND 59 THEN '09. De 55 a 59'
                WHEN TIMESTAMPDIFF(YEAR, fecha_nacimiento, CURDATE()) BETWEEN 60 AND 64 THEN '10. De 60 a 64'
                ELSE '11. De 65 años o más'
            END AS grupo_edad
        FROM appSIP_docente
        WHERE estado = 1
        AND puesto NOT IN ('Investigador por México','Postdoctorado')
        AND SUBSTRING(puesto,1,3) = 'PTC'
    )

    SELECT COALESCE(grupo_edad,'Total') AS 'Grupos de Edad',
        COUNT(CASE WHEN genero='H' THEN 1 END) AS Hombres,
        COUNT(CASE WHEN genero='M' THEN 1 END) AS Mujeres,
        COUNT(*) AS Total
    FROM DocentesEdadPTC
    GROUP BY grupo_edad WITH ROLLUP;
    ";

    $sql8 = "
    WITH DocentesAntiguedad AS (
        SELECT genero,
            CASE
                WHEN TIMESTAMPDIFF(YEAR, fecha_ingreso, CURDATE()) <= 4 THEN '01. De 0 a 4 años'
                WHEN TIMESTAMPDIFF(YEAR, fecha_ingreso, CURDATE()) BETWEEN 5 AND 9 THEN '02. De 5 a 9 años'
                WHEN TIMESTAMPDIFF(YEAR, fecha_ingreso, CURDATE()) BETWEEN 10 AND 14 THEN '03. De 10 a 14 años'
                WHEN TIMESTAMPDIFF(YEAR, fecha_ingreso, CURDATE()) BETWEEN 15 AND 19 THEN '04. De 15 a 19 años'
                WHEN TIMESTAMPDIFF(YEAR, fecha_ingreso, CURDATE()) BETWEEN 20 AND 24 THEN '05. De 20 a 24 años'
                WHEN TIMESTAMPDIFF(YEAR, fecha_ingreso, CURDATE()) BETWEEN 25 AND 29 THEN '06. De 25 a 29 años'
                ELSE '07. De 30 años o más'
            END AS antiguedad
        FROM appSIP_docente
        WHERE estado = 1
        AND puesto NOT IN ('Investigador por México','Postdoctorado')
        AND fecha_ingreso IS NOT NULL
    )

    SELECT COALESCE(antiguedad,'Total') AS 'Antigüedad',
        COUNT(CASE WHEN genero='H' THEN 1 END) AS Hombres,
        COUNT(CASE WHEN genero='M' THEN 1 END) AS Mujeres,
        COUNT(*) AS Total
    FROM DocentesAntiguedad
    GROUP BY antiguedad WITH ROLLUP;
    ";
    $sql9 = "
    WITH ProgramasUnicos AS (
        SELECT DISTINCT programa_educativo
        FROM appSIP_programas
    ),
    ProgramasClasificados AS (
        SELECT CASE
                WHEN programa_educativo LIKE 'Licenciatura%' 
                    OR programa_educativo LIKE 'Ingeniería%'
                    OR programa_educativo LIKE 'Ingenieria%' 
                        THEN 'Licenciatura e Ingenierías'

                WHEN programa_educativo LIKE 'Maestría%' 
                    OR programa_educativo LIKE 'Maestria%' 
                        THEN 'Maestría'

                WHEN programa_educativo LIKE 'Doctorado%' 
                        THEN 'Doctorado'
            END AS Nivel
        FROM ProgramasUnicos
        WHERE programa_educativo LIKE 'Licenciatura%'
        OR programa_educativo LIKE 'Ingeniería%'
        OR programa_educativo LIKE 'Ingenieria%'
        OR programa_educativo LIKE 'Maestría%'
        OR programa_educativo LIKE 'Maestria%'
        OR programa_educativo LIKE 'Doctorado%'
    )

    SELECT COALESCE(Nivel,'Total') AS Nivel,
        COUNT(*) AS `Carreras / Programas`
    FROM ProgramasClasificados
    GROUP BY Nivel WITH ROLLUP;
    ";

    // =====================================================
    // EXPORTAR A EXCEL (una hoja por cada reporte del 911)
    // Se activa con: 911.php?exportar=excel
    // =====================================================
    if (isset($_GET['exportar']) && $_GET['exportar'] === 'excel') {

        // Nombre de hoja (máx. 31 caracteres) => consulta SQL
        $hojas_excel = [
            '1 Resumen General'       => $sql1,
            '2 Nivel de Estudios'     => $sql2,
            '3 Tiempo de Dedicacion'  => $sql3,
            '4 Horas PXA'             => $sql4,
            '5 PXA sin programa'      => $sql_pxa_sin_programa,
            '6 Grados por Personal'   => $sql5,
            '7 Lic e Ingenieria'      => $sql6_lic,
            '8 Posgrado'              => $sql6_pos,
            '9 Grupos de Edad'        => $sql7,
            '9b Grupos de Edad PTC'   => $sql7_ptc,
            '10 Antiguedad'           => $sql8,
            '11 Carreras por Nivel'   => $sql9,
        ];

        // Carga de PhpSpreadsheet (Composer). Acepta carpeta "vendor" o "vendedor".
        $autoload = __DIR__ . '/vendor/autoload.php';
        if (!file_exists($autoload)) {
            $autoload = __DIR__ . '/vendedor/autoload.php';
        }
        require_once $autoload;

        $spreadsheet = new Spreadsheet();
        $primera = true;

        foreach ($hojas_excel as $nombreHoja => $sqlHoja) {
            if ($primera) {
                $ws = $spreadsheet->getActiveSheet();
                $primera = false;
            } else {
                $ws = $spreadsheet->createSheet();
            }
            $ws->setTitle($nombreHoja);

            $res = $conn->query($sqlHoja);

            if (!$res || $res->num_rows === 0) {
                $ws->setCellValue('A1', 'Sin resultados');
                continue;
            }

            // Encabezados
            $encabezados = [];
            foreach ($res->fetch_fields() as $campo) {
                $encabezados[] = $campo->name;
            }
            $ws->fromArray($encabezados, null, 'A1');

            $ultimaCol = count($encabezados);
            $rangoEnc = 'A1:' . \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($ultimaCol) . '1';
            $ws->getStyle($rangoEnc)->getFont()->setBold(true);
            $ws->getStyle($rangoEnc)->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setRGB('CFE2FF');

            // Filas
            $fila = 2;
            while ($row = $res->fetch_assoc()) {
                $valores = [];
                foreach ($row as $v) {
                    $valores[] = ($v !== null && is_numeric($v)) ? $v + 0 : $v;
                }
                $ws->fromArray($valores, null, 'A' . $fila);

                // Fila de Total en negritas
                if (in_array('Total', $row, true)) {
                    $rangoFila = 'A' . $fila . ':' . \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($ultimaCol) . $fila;
                    $ws->getStyle($rangoFila)->getFont()->setBold(true);
                }
                $fila++;
            }

            // Ancho automático de columnas
            for ($c = 1; $c <= $ultimaCol; $c++) {
                $ws->getColumnDimensionByColumn($c)->setAutoSize(true);
            }
        }

        // --- Hojas de Infraestructura (911.9I) ---
        $datosInfra = infraExcelFilas(cargarInfra($conn));

        $ws = $spreadsheet->createSheet();
        $ws->setTitle('12 Infraestructura');
        $ws->fromArray(['Sección', 'Pregunta', 'Concepto', 'Valor'], null, 'A1');
        $ws->fromArray($datosInfra['general'], null, 'A2');
        $ws->getStyle('A1:D1')->getFont()->setBold(true);
        foreach (range(1, 4) as $c) { $ws->getColumnDimensionByColumn($c)->setAutoSize(true); }

        $ws2 = $spreadsheet->createSheet();
        $ws2->setTitle('13 Edificios');
        $ws2->fromArray(['Edificio', 'Niveles', 'Espacios', 'Paredes', 'Techos', 'Pisos', 'No. problemas', 'Problemas'], null, 'A1');
        $ws2->fromArray($datosInfra['edificios'], null, 'A2');
        $ws2->getStyle('A1:H1')->getFont()->setBold(true);
        foreach (range(1, 8) as $c) { $ws2->getColumnDimensionByColumn($c)->setAutoSize(true); }

        $spreadsheet->setActiveSheetIndex(0);

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="Reporte_911_' . date('Y-m-d') . '.xlsx"');
        header('Cache-Control: max-age=0');

        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');

        $conn->close();
        exit();
    }
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SIE-ICBI | Reporte 911</title>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link rel="icon" href="https://cdn-icons-png.flaticon.com/512/2942/2942813.png" type="image/png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/home.css">
    <link rel="stylesheet" href="css/911.css">
</head>
<body>
    <script>
        let timeout;
        const logoutTime = 10 * 60 * 1000; // 10 minutos

        function resetTimer() {
            clearTimeout(timeout);
            timeout = setTimeout(() => {
                detenerDetectores();

                fetch('controlador/cerrar_sesion.php')
                .then(() => {
                    Swal.fire({
                        title: 'Sesión expirada',
                        text: 'Tu sesión ha sido cerrada por inactividad.',
                        icon: 'warning',
                        confirmButtonText: 'Ir al inicio',
                        allowOutsideClick: false,
                        allowEscapeKey: false
                    }).then(() => {
                        window.location.href = 'login.php'; 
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
            <a class="navbar-brand fw-bold" href="home.html">SIE-ICBI</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item"><a class="nav-link" href="home.php">Home</a></li>
                    <li class="nav-item"><a class="nav-link" href="registrar.php">Registrar</a></li>
                    <li class="nav-item"><a class="nav-link" href="consulta.php">Consulta</a></li>
                    <li class="nav-item"><a class="nav-link" href="monitoreo.php" <?php if (strpos($rol_u, 'Academico') === 0 && strlen($rol_u) > 9) echo "hidden"; ?>>Monitoreo</a></li>
                    <li class="nav-item"><a class="nav-link" href="estadistica.php" <?php if (strpos($rol_u, 'Academico') === 0 && strlen($rol_u) > 9) echo "hidden"; ?>>Estadística</a></li>
                    <li class="nav-item"><a class="nav-link active" href="911.php" <?php if (strpos($rol_u, 'Academico') === 0 && strlen($rol_u) > 9) echo "hidden"; ?>>911</a></li>
                    <li class="nav-item"><a class="nav-link" href="usuarios.php" <?php if (strpos($rol_u, 'Academico') === 0 && strlen($rol_u) > 9) echo "hidden"; ?>>Usuarios</a></li>
                    <li class="nav-item"><a class="nav-link text-warning" href="controlador/cerrar_sesion.php">Salir</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-5">
        <div class="text-center mb-4">
            <h1 class="display-5 fw-bold text-primary">Dashboard Reporte 911</h1>
            <p class="text-muted">Corte: <strong><?php echo date('d/m/Y h:i:s A'); ?></strong></p>
        </div>

        <div class="d-flex justify-content-end mb-3">
            <a href="911.php?exportar=excel" download class="btn btn-success shadow-sm">
                <i class="fa-solid fa-file-excel me-2"></i>Descargar Reporte 911 (Excel)
            </a>
        </div>

        <ul class="nav nav-tabs mb-4" id="tabs911" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="tab-reporte" data-bs-toggle="tab" data-bs-target="#pane-reporte" type="button" role="tab" aria-controls="pane-reporte" aria-selected="true">
                    <i class="fa-solid fa-chart-column me-2"></i>Reporte 911
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="tab-infra" data-bs-toggle="tab" data-bs-target="#pane-infra" type="button" role="tab" aria-controls="pane-infra" aria-selected="false">
                    <i class="fa-solid fa-building me-2"></i>Infraestructura
                </button>
            </li>
        </ul>

        <div class="tab-content">

            <!-- ========== PESTAÑA 1: REPORTE 911 ========== -->
            <div class="tab-pane fade show active" id="pane-reporte" role="tabpanel" aria-labelledby="tab-reporte" tabindex="0">
                <?php
                mostrarReporte($conn, $sql1, "1. Resumen General de Docentes (no investigador x Mex, Posd, PXA)", "Muestra el número total de docentes activos clasificados por género, excluyendo al personal con puesto de Investigador por México, Postdoctorado y PXA.");
                mostrarReporte($conn, $sql2, "2. Nivel de Estudios de Docentes (no investigador x Mex, Posd)", "Presenta el nivel académico alcanzado por los docentes activos, agrupado por grado de estudios y género. Se excluye personal Investigador por México y Postdoctorado.");
                mostrarReporte($conn, $sql3, "3. Personal por Tiempo de Dedicación", "Clasifica al personal académico activo según su tipo de contratación: PXA o PTC, mostrando distribución por género.");
                mostrarReporte($conn, $sql4, "4. Horas por Semana (Personal PXA)", "Distribuye al personal PXA activo según el total de horas asignadas por semana en sus programas académicos.");
                mostrarReporte($conn, $sql_pxa_sin_programa, "5. Docentes PXA Sin Programas Asignados", "Lista docentes PXA activos que actualmente no tienen programas educativos asignados en el sistema.");
                mostrarReporte($conn, $sql5, "6. Grados Académicos por Tipo de Personal", "Relaciona el tipo de personal académico (PXA o PTC) con el grado máximo de estudios registrado.");
                
                echo '<div class="report-grid">';
                    mostrarReporte($conn, $sql6_lic, "7. Licenciatura e Ingeniería", "Muestra el nivel de estudios de docentes activos que participan en programas de Licenciatura e Ingeniería.");
                    mostrarReporte($conn, $sql6_pos, "8. Posgrado (Maestría y Doctorado)", "Muestra el nivel de estudios de docentes activos que participan en programas de Maestría o Doctorado.");
                echo '</div>';

                mostrarReporte($conn, $sql7, "9. Grupos de Edad (no investigador x Mex, Posd)", "Distribuye a los docentes activos por grupos de edad y género, excluyendo Investigador por México y Postdoctorado.");
                mostrarReporte($conn, $sql7_ptc, "9b. Grupos de Edad — Solo PTC", "Distribuye únicamente al personal PTC activo por grupos de edad y género, excluyendo Investigador por México y Postdoctorado.");
                mostrarReporte($conn, $sql8, "10. Rangos de Antigüedad (no investigador x Mex, Posd)", "Clasifica a los docentes activos según años de antigüedad institucional y género, excluyendo personal Investigador por México y Postdoctorado.");
                mostrarReporte($conn, $sql9, "11. Número de Carreras por Nivel Académico", "Cuenta los programas educativos únicos registrados, agrupados por nivel académico: Licenciatura, Maestría y Doctorado.");
                ?>
            </div>

            <!-- ========== PESTAÑA 2: INFRAESTRUCTURA ========== -->
            <div class="tab-pane fade" id="pane-infra" role="tabpanel" aria-labelledby="tab-infra" tabindex="0">

                <?php include 'infra_form.php'; ?>

            </div>

        </div>
    </div>

    <footer class="custom-blue text-white text-center py-3 mt-5">
        <div class="container"><small>&copy; <span id="footer-year"></span> Sistema de Consultas - ICBI. Todos los derechos reservados.</small></div>
    </footer>

    <script>
        document.addEventListener('click', function(e) {
            let enlace = e.target.closest('a');
            if (enlace && enlace.href) {
                if (enlace.hasAttribute('download')) return;
                let url = new URL(enlace.href);
                if (url.origin === window.location.origin && enlace.target !== '_blank') {
                    sessionStorage.setItem('navegando', 'true');
                }
            }
        });

        sessionStorage.removeItem('navegando');

        window.addEventListener('unload', function() {
            if (sessionStorage.getItem('navegando') === 'true') {
                sessionStorage.removeItem('navegando');
                return; 
            }
            fetch('controlador/cerrar_sesion.php?auto=true', {
                method: 'GET',
                keepalive: true
            }).catch(e => console.log("Error al cerrar sesión:", e));
        });

        setInterval(function() {
            if (document.visibilityState === 'visible') {
                fetch('controlador/mantener_viva.php').catch(e => console.log);
            }
        }, 20000);

        document.getElementById('footer-year').textContent = new Date().getFullYear();
        if (document.getElementById('year-span')) {
            document.getElementById('year-span').textContent = new Date().getFullYear();
        }
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
            tooltipTriggerList.map(function (tooltipTriggerEl) {
                return new bootstrap.Tooltip(tooltipTriggerEl)
            });

            const hash = window.location.hash;
            if (hash) {
                const boton = document.querySelector('#tabs911 [data-bs-target="' + hash + '"]');
                if (boton) bootstrap.Tab.getOrCreateInstance(boton).show();
            }
            document.querySelectorAll('#tabs911 button[data-bs-toggle="tab"]').forEach(function (btn) {
                btn.addEventListener('shown.bs.tab', function (e) {
                    history.replaceState(null, '', e.target.getAttribute('data-bs-target'));
                });
            });
        });
    </script>
    <script src="js/home.js"></script>
</body>
</html>
<?php $conn->close(); ?>