<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

if (empty($_SESSION['id'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Sesion no valida']);
    exit();
}

require_once '../conexion/conexion.php';

function scalar_int(mysqli $conn, string $sql): int {
    $result = $conn->query($sql);
    if (!$result) {
        return 0;
    }
    $row = $result->fetch_assoc();
    return isset($row['total']) ? (int)$row['total'] : 0;
}

function scalar_float(mysqli $conn, string $sql): float {
    $result = $conn->query($sql);
    if (!$result) {
        return 0.0;
    }
    $row = $result->fetch_assoc();
    return isset($row['valor']) ? (float)$row['valor'] : 0.0;
}

function rows_assoc(mysqli $conn, string $sql): array {
    $result = $conn->query($sql);
    if (!$result) {
        return [];
    }
    $rows = [];
    while ($row = $result->fetch_assoc()) {
        $rows[] = $row;
    }
    return $rows;
}

$docenteGlobal = scalar_int($conn, "SELECT COUNT(*) AS total FROM appSIP_docente");
$docenteGlobalActivos = scalar_int($conn, "SELECT COUNT(*) AS total FROM appSIP_docente WHERE estado = 1");

$regActualActivos = scalar_int($conn, "SELECT COUNT(*) AS total FROM appSIP_docente WHERE estado = 1 AND YEAR(registrado) = YEAR(CURDATE())");
$totalActual = scalar_int($conn, "SELECT COUNT(*) AS total FROM appSIP_docente WHERE YEAR(registrado) = YEAR(CURDATE())");

$regAnteriorActivos = scalar_int($conn, "SELECT COUNT(*) AS total FROM appSIP_docente WHERE estado = 1 AND YEAR(registrado) < YEAR(CURDATE())");
$totalAnterior = scalar_int($conn, "SELECT COUNT(*) AS total FROM appSIP_docente WHERE YEAR(registrado) < YEAR(CURDATE())");

$totalDocentes = scalar_int(
    $conn,
    "SELECT COUNT(*) AS total
     FROM appSIP_docente
     WHERE puesto NOT LIKE 'Investigador por Mex%'
       AND puesto <> 'Postdoctorado'"
);
$totalInvesMx = scalar_int($conn, "SELECT COUNT(*) AS total FROM appSIP_docente WHERE puesto LIKE 'Investigador por Mex%'");
$totalPostDoc = scalar_int($conn, "SELECT COUNT(*) AS total FROM appSIP_docente WHERE puesto = 'Postdoctorado'");

$activosDocentes = scalar_int(
    $conn,
    "SELECT COUNT(*) AS total
     FROM appSIP_docente
     WHERE estado = 1
       AND puesto NOT LIKE 'Investigador por Mex%'
       AND puesto <> 'Postdoctorado'"
);
$activosInvesMx = scalar_int($conn, "SELECT COUNT(*) AS total FROM appSIP_docente WHERE estado = 1 AND puesto LIKE 'Investigador por Mex%'");
$activosPostDoc = scalar_int($conn, "SELECT COUNT(*) AS total FROM appSIP_docente WHERE estado = 1 AND puesto = 'Postdoctorado'");

$totalPtc = scalar_int($conn, "SELECT COUNT(*) AS total FROM appSIP_docente WHERE estado = 1 AND puesto = 'PTC'");
$totalPxa = scalar_int($conn, "SELECT COUNT(*) AS total FROM appSIP_docente WHERE estado = 1 AND puesto = 'PXA'");

$ptcDoctorado = scalar_int($conn, "
    SELECT COUNT(*) AS total 
    FROM appSIP_docente 
    WHERE estado = 1 
      AND puesto = 'PTC' 
      AND grado = 'Doctorado'
");

$ptcMaestria = scalar_int($conn, "
    SELECT COUNT(*) AS total 
    FROM appSIP_docente 
    WHERE estado = 1 
      AND puesto = 'PTC' 
      AND grado = 'Maestria'
");
// NUEVO: Total de "Técnicos" (agrupa los 7 tipos de contratación que inician con TD)
$totalTecnicos = scalar_int($conn, "
    SELECT COUNT(*) AS total 
    FROM appSIP_docente 
    WHERE estado = 1 
      AND puesto IN ('TDAMT','TDABTC','TDACTC','TDAATC','TDTATC','TDTBTC','TDTCTC')
");

$totalSnii = scalar_int($conn, 
    "SELECT COUNT(*) AS total 
     FROM appSIP_snii s
     INNER JOIN appSIP_docente d ON s.investigadors_id = d.id
     WHERE s.snii = 1 
       AND d.estado = 1
       AND CURDATE() BETWEEN s.fecha_iniciosnii AND s.fecha_terminosnii"
);

$totalProdep = scalar_int($conn, "
    SELECT COUNT(*) AS total 
    FROM appSIP_prodep p
    INNER JOIN appSIP_docente d ON p.investigadorp_id = d.id
    WHERE p.prodep = 1 
      AND d.estado = 1
      AND CURDATE() BETWEEN p.fecha_iniciopro AND p.fecha_terminopro
");

$totalAmbos = scalar_int($conn, "
    SELECT COUNT(*) AS total 
    FROM appSIP_docente d
    INNER JOIN appSIP_snii s ON d.id = s.investigadors_id
    INNER JOIN appSIP_prodep p ON d.id = p.investigadorp_id
    WHERE d.estado = 1 
      AND s.snii = 1 
      AND p.prodep = 1
      AND CURDATE() BETWEEN s.fecha_iniciosnii AND s.fecha_terminosnii
      AND CURDATE() BETWEEN p.fecha_iniciopro AND p.fecha_terminopro
");

$totalProgramas = scalar_int($conn, "
    SELECT COUNT(DISTINCT p.programa_educativo) AS total 
    FROM appSIP_programas p
    INNER JOIN appSIP_docente d ON p.docente_id = d.id
    WHERE d.estado = 1
");

$promedioHoras = scalar_float($conn, "
    SELECT COALESCE(AVG(p.numero_horas), 0) AS valor 
    FROM appSIP_programas p
    INNER JOIN appSIP_docente d ON p.docente_id = d.id
    WHERE d.estado = 1
");

// Verifica si es area_Academica o area_academica según tu PHPMyAdmin
$totalAreas = scalar_int($conn, "
    SELECT COUNT(DISTINCT area_Academica) AS total 
    FROM appSIP_docente 
    WHERE estado = 1 
      AND area_Academica IS NOT NULL 
      AND area_Academica != '' 
      AND area_Academica NOT IN ('DES', 'Ninguna')
");

$porcentajeSnii = $totalPtc > 0 ? round(($totalSnii / $totalPtc) * 100) : 0;
$porcentajeProdep = $totalPtc > 0 ? round(($totalProdep / $totalPtc) * 100) : 0;

$docentesRecientes = rows_assoc(
    $conn,
    "SELECT id, apellido_paterno, nombre, registrado
     FROM appSIP_docente
     WHERE estado = 1
     ORDER BY id DESC
     LIMIT 5"
);

$docentesPorVencer = rows_assoc(
    $conn,
    "SELECT d.nombre, d.apellido_paterno, 'SNII' AS tipo,
            s.fecha_terminosnii AS fecha_termino,
            DATEDIFF(s.fecha_terminosnii, CURDATE()) AS dias_restantes
     FROM appSIP_snii s
     INNER JOIN appSIP_docente d ON d.id = s.investigadors_id
     WHERE s.snii = 1 
       AND d.estado = 1 
       AND s.fecha_terminosnii IS NOT NULL
       AND s.fecha_terminosnii BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 90 DAY)

     UNION ALL

     SELECT d.nombre, d.apellido_paterno, 'PRODEP' AS tipo,
            p.fecha_terminopro AS fecha_termino,
            DATEDIFF(p.fecha_terminopro, CURDATE()) AS dias_restantes
     FROM appSIP_prodep p
     INNER JOIN appSIP_docente d ON d.id = p.investigadorp_id
     WHERE p.prodep = 1 
       AND d.estado = 1 
       AND p.fecha_terminopro IS NOT NULL
       AND p.fecha_terminopro BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 90 DAY)

     ORDER BY dias_restantes ASC
     LIMIT 8"
);

$nivelSniiRows = rows_assoc(
    $conn,
    "SELECT COALESCE(s.catonivel, 'Sin nivel') AS etiqueta, COUNT(*) AS total
     FROM appSIP_snii s
     INNER JOIN appSIP_docente d ON d.id = s.investigadors_id
     WHERE s.snii = 1
       AND d.estado = 1
       AND d.puesto NOT LIKE 'Investigador por Mex%'
       AND d.puesto <> 'Postdoctorado'
       AND CURDATE() BETWEEN s.fecha_iniciosnii AND s.fecha_terminosnii
     GROUP BY s.catonivel
     ORDER BY s.catonivel"
);

$gradoRows = rows_assoc(
    $conn,
    "SELECT COALESCE(grado, 'Sin dato') AS etiqueta, COUNT(*) AS total
     FROM appSIP_docente
     WHERE estado = 1 -- <--- Solo docentes activos
       AND puesto NOT LIKE 'Investigador por Mex%'
       AND puesto <> 'Postdoctorado'
     GROUP BY grado
     ORDER BY grado"
);

$horasRows = rows_assoc(
    $conn,
    "SELECT p.programa_educativo AS etiqueta, ROUND(AVG(p.numero_horas), 1) AS total
     FROM appSIP_programas p
     INNER JOIN appSIP_docente d ON p.docente_id = d.id
     WHERE d.estado = 1
     GROUP BY p.programa_educativo
     ORDER BY total DESC
     LIMIT 10"
);

$activos = scalar_int($conn, "SELECT COUNT(*) AS total FROM appSIP_docente WHERE estado = 1");
$inactivos = scalar_int($conn, "SELECT COUNT(*) AS total FROM appSIP_docente WHERE estado = 0");

$conSnii = scalar_int($conn, "
    SELECT COUNT(*) AS total 
    FROM appSIP_snii s
    INNER JOIN appSIP_docente d ON s.investigadors_id = d.id
    WHERE s.snii = 1 
      AND d.estado = 1 
      AND d.puesto NOT LIKE 'Investigador por Mex%'
      AND d.puesto <> 'Postdoctorado'
      AND CURDATE() BETWEEN s.fecha_iniciosnii AND s.fecha_terminosnii
");

$sinSnii = scalar_int($conn, "
    SELECT COUNT(*) AS total
    FROM appSIP_docente d
    LEFT JOIN appSIP_snii s ON d.id = s.investigadors_id
    WHERE d.estado = 1 
      AND d.puesto NOT LIKE 'Investigador por Mex%'
      AND d.puesto <> 'Postdoctorado'
      AND (
          s.snii = 0 
          OR s.snii IS NULL 
          OR CURDATE() NOT BETWEEN s.fecha_iniciosnii AND s.fecha_terminosnii
      )
");

$conProdep = scalar_int(
    $conn,
    "SELECT COUNT(*) AS total
     FROM appSIP_prodep p
     INNER JOIN appSIP_docente d ON d.id = p.investigadorp_id
     WHERE p.prodep = 1
        AND d.estado = 1  -- <--- Filtro de docentes activos
        AND d.puesto NOT LIKE 'Investigador por Mex%'
        AND d.puesto <> 'Postdoctorado'
        AND CURDATE() BETWEEN p.fecha_iniciopro AND p.fecha_terminopro"
);

$sinProdep = scalar_int($conn, "
    SELECT COUNT(*) AS total
    FROM appSIP_docente d
    LEFT JOIN appSIP_prodep p ON d.id = p.investigadorp_id
    WHERE d.estado = 1
      AND d.puesto NOT LIKE 'Investigador por Mex%'
      AND d.puesto <> 'Postdoctorado'
      AND (
          p.prodep = 0 
          OR p.prodep IS NULL 
          OR CURDATE() NOT BETWEEN p.fecha_iniciopro AND p.fecha_terminopro
      )
");

echo json_encode([
    'ok' => true,
    'kpis' => [
        'docente_global' => $docenteGlobal,
        'docente_global_activos' => $docenteGlobalActivos,
        'registrados_actual_activos' => $regActualActivos,
        'total_actual' => $totalActual,
        'registrados_anterior_activos' => $regAnteriorActivos,
        'total_anterior' => $totalAnterior,
        'total_docentes' => $totalDocentes,
        'total_invesmx' => $totalInvesMx,
        'total_postdoc' => $totalPostDoc,
        'activos_docentes' => $activosDocentes,
        'activos_invesmx' => $activosInvesMx,
        'activos_postdoc' => $activosPostDoc,
        'total_ambos' => $totalAmbos,
        'total_ptc' => $totalPtc,
        'total_pxa' => $totalPxa,
        'ptc_doctorado' => $ptcDoctorado,
        'ptc_maestria' => $ptcMaestria,
        'total_tecnicos' => $totalTecnicos,
        'total_snii' => $totalSnii,
        'total_prodep' => $totalProdep,
        'porcentaje_snii' => $porcentajeSnii,
        'porcentaje_prodep' => $porcentajeProdep,
        'total_programas' => $totalProgramas,
        'total_areas' => $totalAreas,
        'promedio_horas' => round($promedioHoras, 1)
    ],
    'listas' => [
        'docentes_recientes' => $docentesRecientes,
        'docentes_por_vencer' => $docentesPorVencer
    ],
    'graficas' => [
        'nivel_snii' => [
            'labels' => array_map(static fn($r) => $r['etiqueta'], $nivelSniiRows),
            'values' => array_map(static fn($r) => (int)$r['total'], $nivelSniiRows)
        ],
        'distribucion_snii' => [
            'labels' => ['Con SNII', 'Sin SNII'],
            'values' => [$conSnii, $sinSnii]
        ],
        'distribucion_prodep' => [
            'labels' => ['Con PRODEP', 'Sin PRODEP'],
            'values' => [$conProdep, $sinProdep]
        ],
        'grado' => [
            'labels' => array_map(static fn($r) => $r['etiqueta'], $gradoRows),
            'values' => array_map(static fn($r) => (int)$r['total'], $gradoRows)
        ],
        'actividad' => [
            'labels' => ['Activos', 'Inactivos'],
            'values' => [$activos, $inactivos]
        ],
        'horas_programa' => [
            'labels' => array_map(static fn($r) => $r['etiqueta'], $horasRows),
            'values' => array_map(static fn($r) => (float)$r['total'], $horasRows)
        ]
    ]
], JSON_UNESCAPED_UNICODE);