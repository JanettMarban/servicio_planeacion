<?php
// =====================
// CONEXIÓN A LA BD
// =====================
$servername = "localhost";
$username   = "root";
$password   = "";
$dbname     = "sie3";
$port       = "3307"; 

$conn = new mysqli($servername, $username, $password, $dbname, $port);

if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");
date_default_timezone_set('America/Mexico_City'); 

// =====================
// GENERAR EXCEL
// =====================
if (isset($_POST['generar'])) {

    $query = "SELECT 
        d.id,
        d.nombre,
        d.apellido_paterno,
        d.apellido_materno,
        d.rfc,
        d.no_empleado,
        d.genero,
        d.area_Academica,
        d.grado,
        d.puesto,

        s.snii,
        s.catonivel,
        s.fecha_iniciosnii,
        s.fecha_terminosnii,

        p.prodep,
        p.fecha_iniciopro,
        p.fecha_terminopro,

        pr.programa_educativo,
        pr.numero_horas

    FROM appSIP_docente d

    LEFT JOIN appSIP_snii s 
    ON d.id = s.investigadors_id

    LEFT JOIN appSIP_prodep p 
    ON d.id = p.investigadorp_id

    LEFT JOIN appSIP_programas pr 
    ON d.id = pr.docente_id

    ORDER BY d.id";

    $resultado = $conn->query($query);

    // Cabeceras para Excel
    header("Content-Type: application/vnd.ms-excel; charset=utf-8");
    header("Content-Disposition: attachment; filename=docentes.xls");
    header("Pragma: no-cache");
    header("Expires: 0");

    // Encabezados de columnas
    echo "<table border='1'>";
    echo "<tr>
        <th>ID</th>
        <th>Nombre</th>
        <th>Apellido Paterno</th>
        <th>Apellido Materno</th>
        <th>RFC</th>
        <th>No Empleado</th>
        <th>Género</th>
        <th>Área Académica</th>
        <th>Grado</th>
        <th>Puesto</th>
        <th>SNII</th>
        <th>Categoría Nivel</th>
        <th>Fecha Inicio SNII</th>
        <th>Fecha Término SNII</th>
        <th>PRODEP</th>
        <th>Fecha Inicio PRODEP</th>
        <th>Fecha Término PRODEP</th>
        <th>Programa Educativo</th>
        <th>Número de Horas</th>
    </tr>";

    // Datos
    while ($fila = $resultado->fetch_assoc()) {
        echo "<tr>
            <td>{$fila['id']}</td>
            <td>{$fila['nombre']}</td>
            <td>{$fila['apellido_paterno']}</td>
            <td>{$fila['apellido_materno']}</td>
            <td>{$fila['rfc']}</td>
            <td>{$fila['no_empleado']}</td>
            <td>{$fila['genero']}</td>
            <td>{$fila['area_Academica']}</td>
            <td>{$fila['grado']}</td>
            <td>{$fila['puesto']}</td>
            <td>{$fila['snii']}</td>
            <td>{$fila['catonivel']}</td>
            <td>{$fila['fecha_iniciosnii']}</td>
            <td>{$fila['fecha_terminosnii']}</td>
            <td>{$fila['prodep']}</td>
            <td>{$fila['fecha_iniciopro']}</td>
            <td>{$fila['fecha_terminopro']}</td>
            <td>{$fila['programa_educativo']}</td>
            <td>{$fila['numero_horas']}</td>
        </tr>";
    }

    echo "</table>";
    exit;
}
?>

<!-- =====================
     HTML BOTÓN
===================== -->
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Exportar a Excel</title>
</head>
<body>

<h2>Exportar datos a Excel</h2>

<form method="POST">
    <button type="submit" name="generar">Generar Excel</button>
</form>

</body>
</html>