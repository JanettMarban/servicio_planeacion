<?php
require_once '../conexion/conexion.php';

if (isset($_POST['id'])) {
    $id = $_POST['id'];
    
    // Incluimos todos los campos requeridos por el modal
    $query = "SELECT d.*, 
                     p.prodep, p.fecha_iniciopro, p.fecha_terminopro, 
                     s.catonivel, s.fecha_iniciosnii, s.fecha_terminosnii, s.snii
              FROM appSIP_docente d
              LEFT JOIN appSIP_prodep p ON d.id = p.investigadorp_id
              LEFT JOIN appSIP_snii s ON d.id = s.investigadors_id
              WHERE d.id = ?";
              
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $resultado = $stmt->get_result();
    echo json_encode($resultado->fetch_assoc());
}
?>