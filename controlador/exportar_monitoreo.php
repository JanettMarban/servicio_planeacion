<?php
session_start();
if (empty($_SESSION['id'])) exit("Acceso denegado");

require_once '../conexion/conexion.php';
$conn->set_charset("utf8mb4");

// Consulta mejorada de monitoreo con JOINS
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
          LEFT JOIN auth_user u3 ON m.actualizacion_usuarioM = u3.id
          ORDER BY d.id ASC";

$resultado = $conn->query($query);

// Configuración de Headers para Excel
header("Content-Type: application/vnd.ms-excel; charset=UTF-8");
header("Content-Disposition: attachment; filename=Reporte_Monitoreo_Docentes.xls");
header("Pragma: no-cache");
header("Expires: 0");

// BOM para visualización correcta de acentos en Excel
echo "\xEF\xBB\xBF";
echo '<meta http-equiv="Content-Type" content="text/html; charset=UTF-8">';

echo "<table border='1'>
<tr style='background-color:#1d4ed8;color:white;'>
    <th>ID Monitoreo</th>
    <th>ID Docente</th>
    <th>Nombre Completo</th>
    <th>Estado Docente</th>
    <th>Fecha Registro</th>
    <th>Registrado por</th>
    <th>Última Act. Datos</th>
    <th>Actualizado por (Datos)</th>
    <th>Última Act. Programas</th>
    <th>Actualizado por (Programas)</th>
</tr>";

while ($f = $resultado->fetch_assoc()) {
    $nombreCompleto = $f['apellido_paterno'] . " " . $f['apellido_materno'] . " " . $f['nombre'];
    $estado = ($f['estado'] == 1) ? 'Activo' : 'Inactivo';

    echo "<tr>
        <td>" . htmlspecialchars($f['id']) . "</td>
        <td>" . htmlspecialchars($f['id_docente']) . "</td>
        <td>" . htmlspecialchars($nombreCompleto) . "</td>
        <td>" . $estado . "</td>
        <td>" . htmlspecialchars($f['fecha_registro']) . "</td>
        <td>" . htmlspecialchars($f['usuario_registro'] ?? 'N/A') . "</td>
        <td>" . htmlspecialchars($f['fecha_actualizacionD'] ?? 'Sin cambios') . "</td>
        <td>" . htmlspecialchars($f['usuario_actualizacionD'] ?? 'N/A') . "</td>
        <td>" . htmlspecialchars($f['fecha_actualizacionM'] ?? 'Sin cambios') . "</td>
        <td>" . htmlspecialchars($f['usuario_actualizacionM'] ?? 'N/A') . "</td>
    </tr>";
}

echo "</table>";
exit();
?>