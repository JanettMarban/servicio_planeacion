<?php
session_start();
require_once '../conexion/conexion.php';

// Actualizar el tiempo de último acceso
$_SESSION['ultimo_acceso'] = time();

header('Content-Type: application/json');

$response = [
    "status" => "error",
    "titulo" => "Error de Actualización",
    "mensaje" => "No se recibieron los datos correctos.",
    "icon" => "error",
    "redirigir" => false
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['id'])) {
    $id_usuario_a_editar = (int)$_POST['id'];
    $id_sesion = isset($_SESSION['id']) ? (int)$_SESSION['id'] : 0;

    $username = trim($_POST['username']);
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $email = trim($_POST['email']);
    $password = isset($_POST['password']) ? trim($_POST['password']) : '';

    // 1. Conseguir los datos actuales del usuario antes de actualizar para ver si cambiaron
    $query_actual = $conn->prepare("SELECT username FROM auth_user WHERE id = ?");
    $query_actual->bind_param("i", $id_usuario_a_editar);
    $query_actual->execute();
    $resultado_actual = $query_actual->get_result()->fetch_assoc();
    $query_actual->close();

    $username_actual = $resultado_actual['username'] ?? '';

    // Detectar si hubo cambios críticos en el usuario actual de la sesión
    $cambio_critico = false;
    if ($id_usuario_a_editar === $id_sesion) {
        if ($username !== $username_actual || $password !== '') {
            $cambio_critico = true;
        }
    }

    // 2. Preparar y ejecutar la actualización en la Base de Datos
    if ($password !== '') {
        $password_hashed = password_hash($password, PASSWORD_BCRYPT);
        $stmt = $conn->prepare("UPDATE auth_user SET username = ?, first_name = ?, last_name = ?, email = ?, password = ? WHERE id = ?");
        $stmt->bind_param("sssssi", $username, $first_name, $last_name, $email, $password_hashed, $id_usuario_a_editar);
    } else {
        $stmt = $conn->prepare("UPDATE auth_user SET username = ?, first_name = ?, last_name = ?, email = ? WHERE id = ?");
        $stmt->bind_param("ssssi", $username, $first_name, $last_name, $email, $id_usuario_a_editar);
    }
    
    if ($stmt->execute()) {
        $response["status"] = "success";
        $response["icon"] = "success";

        if ($cambio_critico) {
            // Si es el mismo usuario de la sesión y cambió datos críticos, destruimos la sesión aquí
            session_destroy();
            
            $response["titulo"] = "Cerrando Sesión";
            $response["mensaje"] = "Cambio de usuario y/o contraseña detectado. Por seguridad, inicia sesión nuevamente.";
            $response["redirigir"] = "login.php"; // Indicamos la redirección al login
        } else {
            $response["titulo"] = "¡Éxito!";
            $response["mensaje"] = "Datos del usuario actualizados.";
            $response["redirigir"] = "usuarios.php"; // Refresco normal de la tabla
        }
    } else {
        $response["mensaje"] = "Error al actualizar en la base de datos: " . $stmt->error;
    }
    $stmt->close();
}

echo json_encode($response);
exit();
?>