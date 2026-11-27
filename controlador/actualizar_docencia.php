<?php
require_once '../conexion/conexion.php';

// Establecemos el header de JSON al principio
header('Content-Type: application/json');

if (isset($_POST['id']) && isset($_POST['docencia'])) {
    $id = intval($_POST['id']);
    $docencia = intval($_POST['docencia']);

    // Iniciamos transacción para asegurar que se cumplan ambas consultas o ninguna
    $conn->begin_transaction();

    try {
        if ($docencia == 0) {
            // 1. Actualizar estado a 0
            $sql1 = "UPDATE appSIP_docente SET docencia = 0 WHERE id = ?";
            $stmt = $conn->prepare($sql1);
            $stmt->bind_param("i", $id);
            $stmt->execute();

            // 2. Eliminar programas asociados
            $sql2 = "DELETE FROM appSIP_programas WHERE docente_id = ?";
            $stmt2 = $conn->prepare($sql2);
            $stmt2->bind_param("i", $id);
            $stmt2->execute();
            $stmt2->close();
        } else {
            // Actualizar estado a 1
            $sql = "UPDATE appSIP_docente SET docencia = 1 WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $id);
            $stmt->execute();
        }

        // Si llegamos aquí sin errores, confirmamos los cambios
        $conn->commit();
        echo json_encode(['status' => 'success']);

    } catch (Exception $e) {
        // Si algo falla, revertimos todo
        $conn->rollback();
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }

    if (isset($stmt)) $stmt->close();
} else {
    echo json_encode(['status' => 'error', 'message' => 'Datos incompletos']);
}