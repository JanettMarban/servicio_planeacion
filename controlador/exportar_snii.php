<?php
session_start();
if (empty($_SESSION['id'])) {
    exit("Acceso denegado");
}

include_once("../conexion/conexion.php");
$conn->set_charset("utf8mb4");

$query = "SELECT 
    d.*, 
    s.catonivel, 
    s.fecha_iniciosnii, 
    s.fecha_terminosnii, 
    s.snii
FROM appSIP_snii s
INNER JOIN appSIP_docente d ON s.investigadors_id = d.id
WHERE s.snii = 1  
  AND d.estado = 1  
  AND CURDATE() BETWEEN s.fecha_iniciosnii AND s.fecha_terminosnii
ORDER BY d.nombre ASC";

$resultado = $conn->query($query);

header("Content-Type: application/vnd.ms-excel; charset=UTF-8");
header("Content-Disposition: attachment; filename=docentes_snii_activos.xls");
header("Pragma: no-cache");
header("Expires: 0");

echo "\xEF\xBB\xBF"; // BOM UTF-8

echo '<meta http-equiv="Content-Type" content="text/html; charset=UTF-8">';

echo "<table border='1'>
<tr style='background-color:#0f766e;color:white;'>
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
    <th>SNII</th>
    <th>Nivel SNII</th>
    <th>Inicio SNII</th>
    <th>Fin SNII</th>
</tr>";

while ($fila = $resultado->fetch_assoc()) {
    $docencia = ($fila['docencia'] == 1) ? 'Sí' : 'No';
    $tieneSnii = ($fila['snii'] == 1) ? 'Sí' : 'No';
    echo "<tr>
        <td>" . htmlspecialchars($fila['id']) . "</td>
        <td>" . htmlspecialchars($fila['no_empleado']) . "</td>
        <td>" . htmlspecialchars($fila['nombre']) . "</td>
        <td>" . htmlspecialchars($fila['apellido_paterno']) . "</td>
        <td>" . htmlspecialchars($fila['apellido_materno']) . "</td>
        <td>" . htmlspecialchars($fila['fecha_nacimiento']) . "</td>
        <td>" . htmlspecialchars($fila['rfc']) . "</td>
        <td>" . htmlspecialchars($fila['genero']) . "</td>
        <td>" . htmlspecialchars($fila['grado']) . "</td>
        <td>" . htmlspecialchars($fila['area_Academica']) . "</td>
        <td>" . htmlspecialchars($fila['puesto']) . "</td>
        <td>" . htmlspecialchars($fila['estado']) . "</td>
        <td>" . htmlspecialchars($fila['fecha_ingreso']) . "</td>
        <td>" . htmlspecialchars($fila['registrado']) . "</td>
        <td>" . $docencia . "</td>
        <td>" . htmlspecialchars($fila['cuerpo_academico']) . "</td>
        <td>" . htmlspecialchars($fila['linea_investigacion']) . "</td>
        <td>" . htmlspecialchars($fila['grupo_investigacion']) . "</td>
        <td>" . $tieneSnii . "</td>
        <td>".htmlspecialchars($fila['catonivel'])."</td>
        <td>".htmlspecialchars($fila['fecha_iniciosnii'])."</td>
        <td>".htmlspecialchars($fila['fecha_terminosnii'])."</td>
    </tr>";
}

echo "</table>";
exit();
?>