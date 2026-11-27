<?php
require_once '../conexion/conexion.php';

$id = intval($_POST['id']);
$docencia = intval($_POST['docencia']);

if ($docencia == 0) {

    $sql1 = "UPDATE appSIP_docente SET docencia = 0 WHERE id = ?";
    $stmt1 = $conn->prepare($sql1);
    $stmt1->bind_param("i", $id);
    $stmt1->execute();

    $sql2 = "DELETE FROM appSIP_programas WHERE docente_id = ?";
    $stmt2 = $conn->prepare($sql2);
    $stmt2->bind_param("i", $id);
    $stmt2->execute();

} else {

    $sql = "UPDATE appSIP_docente SET docencia = 1 WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);
    $stmt->execute();
}

echo json_encode(['status'=>'success']);
?>