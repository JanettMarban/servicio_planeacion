<?php
session_start();
if (empty($_SESSION['id'])) exit("Acceso denegado");

include_once("../conexion/conexion.php");
$conn->set_charset("utf8mb4");
$conn->query("SET SESSION group_concat_max_len = 100000");

// --- CONSULTA 1: Resumen ---
$query1 = "SELECT 
               p.programa_educativo, 
               SUM(p.numero_horas) AS total_horas_programa, 
               COUNT(DISTINCT d.id) AS total_docentes_asignados,
               GROUP_CONCAT(
                   DISTINCT CONCAT(d.nombre, ' ', d.apellido_paterno, ' ', d.apellido_materno)
                   ORDER BY d.apellido_paterno ASC 
                   SEPARATOR ', '
               ) AS lista_docentes
           FROM appSIP_programas p
           INNER JOIN appSIP_docente d ON p.docente_id = d.id
           WHERE d.estado = 1 
           GROUP BY p.programa_educativo 
           ORDER BY p.programa_educativo ASC";

// --- CONSULTA 2: Detalle ---
$query2 = "SELECT d.*, p.programa_educativo, p.numero_horas 
           FROM appSIP_docente d 
           INNER JOIN appSIP_programas p ON d.id = p.docente_id 
           WHERE d.estado = 1 
           ORDER BY d.nombre ASC";

// --- CONSULTA EXCLUSIVA: Solo docentes Activos que SÍ tienen SNII vigente ---
$query3 = "SELECT d.*, 
                p.programa_educativo, 
                p.numero_horas,
                s.snii AS es_snii,
                s.catonivel AS nivel_snii,
                s.fecha_iniciosnii,
                s.fecha_terminosnii
            FROM appSIP_docente d 
            -- Primero: Unimos con SNII usando INNER para que solo queden los que SÍ son SNII
            INNER JOIN appSIP_snii s ON d.id = s.investigadors_id 
            -- Segundo: Unimos con Programas usando LEFT para que no se borren los que no tienen carga
            LEFT JOIN appSIP_programas p ON d.id = p.docente_id 
            WHERE d.estado = 1 
            AND s.snii = 1 
            AND CURDATE() BETWEEN s.fecha_iniciosnii AND s.fecha_terminosnii
            ORDER BY d.nombre ASC";

// --- CONSULTA EXCLUSIVA: Solo docentes Activos que SÍ tienen PRODEP vigente ---
$query4 = "SELECT d.*, 
                p.programa_educativo, 
                p.numero_horas,
                pr.prodep AS es_prodep,
                pr.fecha_iniciopro AS inicio_prodep,
                pr.fecha_terminopro AS termino_prodep
            FROM appSIP_docente d 
            -- Primero: Filtramos para que solo queden los que SÍ tienen PRODEP vigente
            INNER JOIN appSIP_prodep pr ON d.id = pr.investigadorp_id
            -- Segundo: Unimos con Programas (LEFT para no borrar a los que no tienen carga)
            LEFT JOIN appSIP_programas p ON d.id = p.docente_id 
            WHERE d.estado = 1 
            AND pr.prodep = 1 
            AND CURDATE() BETWEEN pr.fecha_iniciopro AND pr.fecha_terminopro
            ORDER BY d.nombre ASC";

// --- CONSULTA EXCLUSIVA: Solo docentes Activos que SÍ tienen PRODEP y SNII vigente ---
$query5 = "SELECT d.*, 
            p.programa_educativo, 
            p.numero_horas,
            s.snii AS es_snii,
            s.catonivel AS nivel_snii,
            s.fecha_iniciosnii,
            s.fecha_terminosnii,
            pr.prodep AS es_prodep,
            pr.fecha_iniciopro AS inicio_prodep,
            pr.fecha_terminopro AS termino_prodep
        FROM appSIP_docente d 
        -- Primero: Filtramos obligatoriamente por SNII vigente
        INNER JOIN appSIP_snii s ON d.id = s.investigadors_id 
            AND s.snii = 1 
            AND CURDATE() BETWEEN s.fecha_iniciosnii AND s.fecha_terminosnii
        -- Segundo: Filtramos obligatoriamente por PRODEP vigente
        INNER JOIN appSIP_prodep pr ON d.id = pr.investigadorp_id
            AND pr.prodep = 1 
            AND CURDATE() BETWEEN pr.fecha_iniciopro AND pr.fecha_terminopro
        -- Tercero: Unimos con Programas (opcional para no perder docentes sin carga)
        LEFT JOIN appSIP_programas p ON d.id = p.docente_id 
        WHERE d.estado = 1 
        ORDER BY d.nombre ASC";

$res1 = $conn->query($query1) or die($conn->error); 
$res2 = $conn->query($query2) or die($conn->error);
$res3 = $conn->query($query3) or die($conn->error);
$res4 = $conn->query($query4) or die($conn->error);
$res5 = $conn->query($query5) or die($conn->error);

/* ---------------- HEADERS ---------------- */ 
header("Content-Type: application/vnd.ms-excel; charset=UTF-8");
header("Content-Disposition: attachment; filename=Reporte_Programas_Educativos.xls");
echo "\xEF\xBB\xBF";

// Estructura XML para múltiples hojas
echo '<?xml version="1.0" encoding="UTF-8"?> <?mso-application progid="Excel.Sheet"?> <Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet" xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet"> <Styles> <Style ss:ID="header"> <Font ss:Bold="1" ss:Color="#FFFFFF"/> <Interior ss:Color="#4F81BD" ss:Pattern="Solid"/> </Style> </Styles>';

// --- HOJA 1 ---
echo '<Worksheet ss:Name="Resumen Programa">
<Table>
<Row ss:StyleID="header">
    <Cell><Data ss:Type="String">Programa Educativo</Data></Cell>
    <Cell><Data ss:Type="String">Total Horas</Data></Cell>
    <Cell><Data ss:Type="String">Cantidad de Docentes</Data></Cell>
    <Cell><Data ss:Type="String">Docentes Asignados</Data></Cell>
</Row>';
while ($f = $res1->fetch_assoc()) {
    echo '<Row> <Cell><Data ss:Type="String">'.htmlspecialchars($f['programa_educativo'], ENT_XML1).'</Data></Cell>
    <Cell><Data ss:Type="Number">'.($f['total_horas_programa'] ?? 0).'</Data></Cell>
    <Cell><Data ss:Type="Number">'.($f['total_docentes_asignados'] ?? 0).'</Data></Cell>
    <Cell><Data ss:Type="String">'.htmlspecialchars($f['lista_docentes'], ENT_XML1).'</Data></Cell> </Row>';
}
echo '</Table></Worksheet>';

// --- HOJA 2 ---
echo '<Worksheet ss:Name="Detalle Docente Activos">
<Table>
<Row ss:StyleID="header">
    <Cell><Data ss:Type="String">ID</Data></Cell>
    <Cell><Data ss:Type="String">No. Empleado</Data></Cell>
    <Cell><Data ss:Type="String">Nombre</Data></Cell>
    <Cell><Data ss:Type="String">Apellido Paterno</Data></Cell>
    <Cell><Data ss:Type="String">Apellido Materno</Data></Cell>
    <Cell><Data ss:Type="String">Fecha Nacimiento</Data></Cell>
    <Cell><Data ss:Type="String">RFC</Data></Cell>
    <Cell><Data ss:Type="String">Género</Data></Cell>
    <Cell><Data ss:Type="String">Grado</Data></Cell>
    <Cell><Data ss:Type="String">Área Académica</Data></Cell>
    <Cell><Data ss:Type="String">Puesto</Data></Cell>
    <Cell><Data ss:Type="String">Estado</Data></Cell>
    <Cell><Data ss:Type="String">Fecha_Ingreso</Data></Cell>
    <Cell><Data ss:Type="String">Fecha Registrado</Data></Cell>
    <Cell><Data ss:Type="String">Cuerpo Académico</Data></Cell>
    <Cell><Data ss:Type="String">Línea Investigación</Data></Cell>
    <Cell><Data ss:Type="String">Grupo Investigación</Data></Cell>
    <Cell><Data ss:Type="String">Docencia</Data></Cell>
    <Cell><Data ss:Type="String">Programa</Data></Cell>
    <Cell><Data ss:Type="String">Horas</Data></Cell>
</Row>';
while ($f = $res2->fetch_assoc()) {
    $docencia = ($f['docencia'] == 1) ? 'Sí' : 'No';

    echo '<Row>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['id'] ?? '', ENT_XML1).'</Data></Cell>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['no_empleado'] ?? '', ENT_XML1).'</Data></Cell>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['nombre'] ?? '', ENT_XML1).'</Data></Cell>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['apellido_paterno'] ?? '', ENT_XML1).'</Data></Cell>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['apellido_materno'] ?? '', ENT_XML1).'</Data></Cell>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['fecha_nacimiento'] ?? '', ENT_XML1).'</Data></Cell>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['rfc'] ?? '', ENT_XML1).'</Data></Cell>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['genero'] ?? '', ENT_XML1).'</Data></Cell>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['grado'] ?? '', ENT_XML1).'</Data></Cell>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['area_Academica'] ?? '', ENT_XML1).'</Data></Cell>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['puesto'] ?? '', ENT_XML1).'</Data></Cell>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['estado'] ?? '', ENT_XML1).'</Data></Cell>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['fecha_ingreso'] ?? '', ENT_XML1).'</Data></Cell>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['registrado'] ?? '', ENT_XML1).'</Data></Cell>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['cuerpo_academico'] ?? '', ENT_XML1).'</Data></Cell>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['linea_investigacion'] ?? '', ENT_XML1).'</Data></Cell>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['grupo_investigacion'] ?? '', ENT_XML1).'</Data></Cell>
        <Cell><Data ss:Type="String">'.$docencia.'</Data></Cell>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['programa_educativo'] ?? '', ENT_XML1).'</Data></Cell>
        <Cell><Data ss:Type="Number">'.($f['numero_horas'] ?? 0).'</Data></Cell>
    </Row>';
}
echo '</Table></Worksheet>';

// --- HOJA 3 ---
echo '<Worksheet ss:Name="Detalle Activos SNII">
<Table>
<Row ss:StyleID="header">
    <Cell><Data ss:Type="String">ID</Data></Cell>
    <Cell><Data ss:Type="String">No. Empleado</Data></Cell>
    <Cell><Data ss:Type="String">Nombre</Data></Cell>
    <Cell><Data ss:Type="String">Apellido Paterno</Data></Cell>
    <Cell><Data ss:Type="String">Apellido Materno</Data></Cell>
    <Cell><Data ss:Type="String">Fecha Nacimiento</Data></Cell>
    <Cell><Data ss:Type="String">RFC</Data></Cell>
    <Cell><Data ss:Type="String">Género</Data></Cell>
    <Cell><Data ss:Type="String">Grado</Data></Cell>
    <Cell><Data ss:Type="String">Área Académica</Data></Cell>
    <Cell><Data ss:Type="String">Puesto</Data></Cell>
    <Cell><Data ss:Type="String">Estado</Data></Cell>
    <Cell><Data ss:Type="String">Fecha_Ingreso</Data></Cell>
    <Cell><Data ss:Type="String">Fecha Registrado</Data></Cell>
    <Cell><Data ss:Type="String">Cuerpo Académico</Data></Cell>
    <Cell><Data ss:Type="String">Línea Investigación</Data></Cell>
    <Cell><Data ss:Type="String">Grupo Investigación</Data></Cell>
    <Cell><Data ss:Type="String">Docencia</Data></Cell>
    <Cell><Data ss:Type="String">Programa</Data></Cell>
    <Cell><Data ss:Type="String">Horas</Data></Cell>
    <Cell><Data ss:Type="String">SNII</Data></Cell>
    <Cell><Data ss:Type="String">Nivel SNII</Data></Cell>
    <Cell><Data ss:Type="String">Inicio SNII</Data></Cell>
    <Cell><Data ss:Type="String">Fin SNII</Data></Cell>
    
</Row>';
while ($f = $res3->fetch_assoc()) {
    $docencia = ($f['docencia'] == 1) ? 'Sí' : 'No';
    $tieneSnii = ($f['es_snii'] == 1) ? 'Sí' : 'No';

    echo '<Row>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['id'] ?? '', ENT_XML1).'</Data></Cell>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['no_empleado'] ?? '', ENT_XML1).'</Data></Cell>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['nombre'] ?? '', ENT_XML1).'</Data></Cell>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['apellido_paterno'] ?? '', ENT_XML1).'</Data></Cell>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['apellido_materno'] ?? '', ENT_XML1).'</Data></Cell>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['fecha_nacimiento'] ?? '', ENT_XML1).'</Data></Cell>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['rfc'] ?? '', ENT_XML1).'</Data></Cell>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['genero'] ?? '', ENT_XML1).'</Data></Cell>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['grado'] ?? '', ENT_XML1).'</Data></Cell>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['area_Academica'] ?? '', ENT_XML1).'</Data></Cell>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['puesto'] ?? '', ENT_XML1).'</Data></Cell>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['estado'] ?? '', ENT_XML1).'</Data></Cell>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['fecha_ingreso'] ?? '', ENT_XML1).'</Data></Cell>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['registrado'] ?? '', ENT_XML1).'</Data></Cell>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['cuerpo_academico'] ?? '', ENT_XML1).'</Data></Cell>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['linea_investigacion'] ?? '', ENT_XML1).'</Data></Cell>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['grupo_investigacion'] ?? '', ENT_XML1).'</Data></Cell>
        <Cell><Data ss:Type="String">'.$docencia.'</Data></Cell>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['programa_educativo'] ?? '', ENT_XML1).'</Data></Cell>
        <Cell><Data ss:Type="Number">'.($f['numero_horas'] ?? 0).'</Data></Cell>
        <Cell><Data ss:Type="String">'.$tieneSnii.'</Data></Cell>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['nivel_snii'] ?? '', ENT_XML1).'</Data></Cell>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['fecha_iniciosnii'] ?? '', ENT_XML1).'</Data></Cell>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['fecha_terminosnii'] ?? '', ENT_XML1).'</Data></Cell>
    </Row>';
}
echo '</Table></Worksheet>';

// --- HOJA 4 ---
echo '<Worksheet ss:Name="Detalle Activos PRODEP">
<Table>
<Row ss:StyleID="header">
    <Cell><Data ss:Type="String">ID</Data></Cell>
    <Cell><Data ss:Type="String">No. Empleado</Data></Cell>
    <Cell><Data ss:Type="String">Nombre</Data></Cell>
    <Cell><Data ss:Type="String">Apellido Paterno</Data></Cell>
    <Cell><Data ss:Type="String">Apellido Materno</Data></Cell>
    <Cell><Data ss:Type="String">Fecha Nacimiento</Data></Cell>
    <Cell><Data ss:Type="String">RFC</Data></Cell>
    <Cell><Data ss:Type="String">Género</Data></Cell>
    <Cell><Data ss:Type="String">Grado</Data></Cell>
    <Cell><Data ss:Type="String">Área Académica</Data></Cell>
    <Cell><Data ss:Type="String">Puesto</Data></Cell>
    <Cell><Data ss:Type="String">Estado</Data></Cell>
    <Cell><Data ss:Type="String">Fecha_Ingreso</Data></Cell>
    <Cell><Data ss:Type="String">Fecha Registrado</Data></Cell>
    <Cell><Data ss:Type="String">Cuerpo Académico</Data></Cell>
    <Cell><Data ss:Type="String">Línea Investigación</Data></Cell>
    <Cell><Data ss:Type="String">Grupo Investigación</Data></Cell>
    <Cell><Data ss:Type="String">Docencia</Data></Cell>
    <Cell><Data ss:Type="String">Programa</Data></Cell>
    <Cell><Data ss:Type="String">Horas</Data></Cell>
    <Cell><Data ss:Type="String">PRODEP</Data></Cell>
    <Cell><Data ss:Type="String">Inicio PRODEP</Data></Cell>
    <Cell><Data ss:Type="String">Fin PRODEP</Data></Cell>
</Row>';
while ($f = $res4->fetch_assoc()) {
    $docencia = ($f['docencia'] == 1) ? 'Sí' : 'No';
    $tieneProdep = ($f['es_prodep'] == 1) ? 'Sí' : 'No';

    echo '<Row>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['id'] ?? '', ENT_XML1).'</Data></Cell>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['no_empleado'] ?? '', ENT_XML1).'</Data></Cell>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['nombre'] ?? '', ENT_XML1).'</Data></Cell>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['apellido_paterno'] ?? '', ENT_XML1).'</Data></Cell>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['apellido_materno'] ?? '', ENT_XML1).'</Data></Cell>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['fecha_nacimiento'] ?? '', ENT_XML1).'</Data></Cell>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['rfc'] ?? '', ENT_XML1).'</Data></Cell>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['genero'] ?? '', ENT_XML1).'</Data></Cell>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['grado'] ?? '', ENT_XML1).'</Data></Cell>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['area_Academica'] ?? '', ENT_XML1).'</Data></Cell>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['puesto'] ?? '', ENT_XML1).'</Data></Cell>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['estado'] ?? '', ENT_XML1).'</Data></Cell>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['fecha_ingreso'] ?? '', ENT_XML1).'</Data></Cell>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['registrado'] ?? '', ENT_XML1).'</Data></Cell>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['cuerpo_academico'] ?? '', ENT_XML1).'</Data></Cell>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['linea_investigacion'] ?? '', ENT_XML1).'</Data></Cell>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['grupo_investigacion'] ?? '', ENT_XML1).'</Data></Cell>
        <Cell><Data ss:Type="String">'.$docencia.'</Data></Cell>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['programa_educativo'] ?? '', ENT_XML1).'</Data></Cell>
        <Cell><Data ss:Type="Number">'.($f['numero_horas'] ?? 0).'</Data></Cell>
        <Cell><Data ss:Type="String">'.$tieneProdep.'</Data></Cell>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['inicio_prodep'] ?? '', ENT_XML1).'</Data></Cell>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['termino_prodep'] ?? '', ENT_XML1).'</Data></Cell>
    </Row>';
}
echo '</Table></Worksheet>';

// --- HOJA 5 ---
echo '<Worksheet ss:Name="Detalle A SNII-PRODEP">
<Table>
<Row ss:StyleID="header">
    <Cell><Data ss:Type="String">ID</Data></Cell>
    <Cell><Data ss:Type="String">No. Empleado</Data></Cell>
    <Cell><Data ss:Type="String">Nombre</Data></Cell>
    <Cell><Data ss:Type="String">Apellido Paterno</Data></Cell>
    <Cell><Data ss:Type="String">Apellido Materno</Data></Cell>
    <Cell><Data ss:Type="String">Fecha Nacimiento</Data></Cell>
    <Cell><Data ss:Type="String">RFC</Data></Cell>
    <Cell><Data ss:Type="String">Género</Data></Cell>
    <Cell><Data ss:Type="String">Grado</Data></Cell>
    <Cell><Data ss:Type="String">Área Académica</Data></Cell>
    <Cell><Data ss:Type="String">Puesto</Data></Cell>
    <Cell><Data ss:Type="String">Estado</Data></Cell>
    <Cell><Data ss:Type="String">Fecha_Ingreso</Data></Cell>
    <Cell><Data ss:Type="String">Fecha Registrado</Data></Cell>
    <Cell><Data ss:Type="String">Cuerpo Académico</Data></Cell>
    <Cell><Data ss:Type="String">Línea Investigación</Data></Cell>
    <Cell><Data ss:Type="String">Grupo Investigación</Data></Cell>
    <Cell><Data ss:Type="String">Docencia</Data></Cell>
    <Cell><Data ss:Type="String">Programa</Data></Cell>
    <Cell><Data ss:Type="String">Horas</Data></Cell>
    <Cell><Data ss:Type="String">SNII</Data></Cell>
    <Cell><Data ss:Type="String">Nivel SNII</Data></Cell>
    <Cell><Data ss:Type="String">Inicio SNII</Data></Cell>
    <Cell><Data ss:Type="String">Fin SNII</Data></Cell>
    <Cell><Data ss:Type="String">PRODEP</Data></Cell>
    <Cell><Data ss:Type="String">Inicio PRODEP</Data></Cell>
    <Cell><Data ss:Type="String">Fin PRODEP</Data></Cell>
    
</Row>';
while ($f = $res5->fetch_assoc()) {
    $docencia = ($f['docencia'] == 1) ? 'Sí' : 'No';
    $tieneSnii = ($f['es_snii'] == 1) ? 'Sí' : 'No';
    $tieneProdep = ($f['es_prodep'] == 1) ? 'Sí' : 'No';

    echo '<Row>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['id'] ?? '', ENT_XML1).'</Data></Cell>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['no_empleado'] ?? '', ENT_XML1).'</Data></Cell>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['nombre'] ?? '', ENT_XML1).'</Data></Cell>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['apellido_paterno'] ?? '', ENT_XML1).'</Data></Cell>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['apellido_materno'] ?? '', ENT_XML1).'</Data></Cell>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['fecha_nacimiento'] ?? '', ENT_XML1).'</Data></Cell>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['rfc'] ?? '', ENT_XML1).'</Data></Cell>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['genero'] ?? '', ENT_XML1).'</Data></Cell>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['grado'] ?? '', ENT_XML1).'</Data></Cell>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['area_Academica'] ?? '', ENT_XML1).'</Data></Cell>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['puesto'] ?? '', ENT_XML1).'</Data></Cell>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['estado'] ?? '', ENT_XML1).'</Data></Cell>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['fecha_ingreso'] ?? '', ENT_XML1).'</Data></Cell>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['registrado'] ?? '', ENT_XML1).'</Data></Cell>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['cuerpo_academico'] ?? '', ENT_XML1).'</Data></Cell>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['linea_investigacion'] ?? '', ENT_XML1).'</Data></Cell>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['grupo_investigacion'] ?? '', ENT_XML1).'</Data></Cell>
        <Cell><Data ss:Type="String">'.$docencia.'</Data></Cell>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['programa_educativo'] ?? '', ENT_XML1).'</Data></Cell>
        <Cell><Data ss:Type="Number">'.($f['numero_horas'] ?? 0).'</Data></Cell>
        <Cell><Data ss:Type="String">'.$tieneSnii.'</Data></Cell>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['nivel_snii'] ?? '', ENT_XML1).'</Data></Cell>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['fecha_iniciosnii'] ?? '', ENT_XML1).'</Data></Cell>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['fecha_terminosnii'] ?? '', ENT_XML1).'</Data></Cell>
        <Cell><Data ss:Type="String">'.$tieneProdep.'</Data></Cell>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['inicio_prodep'] ?? '', ENT_XML1).'</Data></Cell>
        <Cell><Data ss:Type="String">'.htmlspecialchars($f['termino_prodep'] ?? '', ENT_XML1).'</Data></Cell>
    </Row>';
}
echo '</Table></Worksheet>';

echo '</Workbook>';
exit();
?>