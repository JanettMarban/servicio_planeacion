<?php
session_start();
if (empty($_SESSION['id'])) exit("Acceso denegado");

include_once("../conexion/conexion.php");
$conn->set_charset("utf8mb4");

/* ---------------- CONFIGURACIÓN DE PESTAÑAS ---------------- */
// Definimos las áreas que queremos como pestañas principales
$areas_principales = ['B', 'CTyM', 'CyE', 'IyA', 'MyF', 'Q'];

header("Content-Type: application/vnd.ms-excel; charset=UTF-8");
header("Content-Disposition: attachment; filename=Reporte_Docentes_Por_Area.xls");
echo "\xEF\xBB\xBF"; // UTF-8 BOM

echo '<?xml version="1.0" encoding="UTF-8"?>
<?mso-application progid="Excel.Sheet"?>
<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet" 
          xmlns:o="urn:schemas-microsoft-com:office:office" 
          xmlns:x="urn:schemas-microsoft-com:office:excel" 
          xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet">
<Styles>
    <Style ss:ID="header">
        <Font ss:Bold="1" ss:Color="#FFFFFF"/>
        <Interior ss:Color="#F97316" ss:Pattern="Solid"/>
    </Style>
</Styles>';

// --- FUNCIÓN PARA GENERAR EL CONTENIDO DE UNA TABLA ---
function generarTablaDocentes($conn, $resultado) {
    echo '<Table>';
    echo '<Row ss:StyleID="header">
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

    while ($f = $resultado->fetch_assoc()) {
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
    echo '</Table>';
}

// GENERAR UNA SOLA PESTAÑA CON TODOS LOS DOCENTES
echo '<Worksheet ss:Name="Docentes">';

// Consulta general
$query = "SELECT * 
          FROM appSIP_docente 
          WHERE estado = 1
          ORDER BY area_Academica ASC, apellido_paterno ASC";

$resultado = $conn->query($query);

// Generar tabla
generarTablaDocentes($conn, $resultado);

echo '</Worksheet>';

echo '</Workbook>';
exit();