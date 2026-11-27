<?php
session_start();
if (empty($_SESSION['id'])) exit("Acceso denegado");

include_once("../conexion/conexion.php");
$conn->set_charset("utf8mb4");

$query = "SELECT no_empleado, nombre, apellido_paterno, apellido_materno, puesto, estado, registrado 
          FROM appSIP_docente 
          WHERE YEAR(registrado) = YEAR(CURDATE()) 
          ORDER BY registrado DESC";

$resultado = $conn->query($query);

// Año actual dinámico
$anio = date('Y');

// Headers correctos
header("Content-Type: application/vnd.ms-excel; charset=UTF-8");
header("Content-Disposition: attachment; filename=Censo_Registros_" . $anio . ".xls");
header("Pragma: no-cache");
header("Expires: 0");

// BOM UTF-8
echo "\xEF\xBB\xBF";

// Meta charset
echo '<meta http-equiv="Content-Type" content="text/html; charset=UTF-8">';

// Estilo
echo "<style>
    .text { mso-number-format:'\@'; }
</style>";

// Tabla
echo "<table border='1'>
<tr style='background-color:#2563eb;color:white;'>
    <th>ID</th>
    <th>No. Empleado</th>
    <th>Nombre</th>
    <th>Apellido Paterno</th>
    <th>Apellido Materno</th>
    <th>Fecha Nacimiento</th>
    <th>RFC</th>
    <th>Género</th>
    <th>Grado</th>
    <th>Área Académica</th>
    <th>Puesto</th>
    <th>Estado</th>
    <th>Fecha Ingreso</th>
    <th>Fecha Registrado</th>
    <th>Docencia</th>
    <th>Cuerpo Académico</th>
    <th>Línea Investigación</th>
    <th>Grupo Investigación</th>
</tr>";

while ($f = $resultado->fetch_assoc()) {
    $docencia = ($f['docencia'] == 1) ? 'Sí' : 'No';

    echo "<tr>
        <td>" . htmlspecialchars($f['id']) . "</td>
        <td>" . htmlspecialchars($f['no_empleado']) . "</td>
        <td>" . htmlspecialchars($f['nombre']) . "</td>
        <td>" . htmlspecialchars($f['apellido_paterno']) . "</td>
        <td>" . htmlspecialchars($f['apellido_materno']) . "</td>
        <td>" . htmlspecialchars($f['fecha_nacimiento']) . "</td>
        <td>" . htmlspecialchars($f['rfc']) . "</td>
        <td>" . htmlspecialchars($f['genero']) . "</td>
        <td>" . htmlspecialchars($f['grado']) . "</td>
        <td>" . htmlspecialchars($f['area_Academica']) . "</td>
        <td>" . htmlspecialchars($f['puesto']) . "</td>
        <td>" . htmlspecialchars($f['estado']) . "</td>
        <td>" . htmlspecialchars($f['fecha_ingreso']) . "</td>
        <td>" . htmlspecialchars($f['registrado']) . "</td>
        <td>" . $docencia . "</td>
        <td>" . htmlspecialchars($f['cuerpo_academico']) . "</td>
        <td>" . htmlspecialchars($f['linea_investigacion']) . "</td>
        <td>" . htmlspecialchars($f['grupo_investigacion']) . "</td>
    </tr>";
}

echo "</table>";
exit();
?>