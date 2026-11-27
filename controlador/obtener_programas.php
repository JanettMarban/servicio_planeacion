<?php
header('Content-Type: application/json');
require_once '../conexion/conexion.php';

if (isset($_POST['docente_id'])) {
    $docente_id = $_POST['docente_id'];

    // Consultamos si el docente tiene marcada la docencia
    $sqlDocente = "SELECT docencia FROM appSIP_docente WHERE id = $docente_id";
    $resDocente = $conn->query($sqlDocente);
    $docencia = $resDocente->fetch_assoc()['docencia'];

    // Consultamos los programas
    $sqlProg = "SELECT * FROM appSIP_programas WHERE docente_id = $docente_id";
    $resProg = $conn->query($sqlProg);
    $programas = [];
    while($row = $resProg->fetch_assoc()) { $programas[] = $row; }

    // Devolvemos ambos datos
    echo json_encode([
        'imparte_docencia' => (int)$docencia,
        'programas' => $programas
    ]);
} else {
    echo json_encode(['error' => 'No se proporcionó ID']);
}
?>