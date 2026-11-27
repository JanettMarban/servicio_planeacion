<?php
session_start();
require_once '../conexion/conexion.php';

// Mantener vivo el tiempo de acceso de la sesión actual
$_SESSION['ultimo_acceso'] = time();
header('Content-Type: application/json');

$response = [
    "status" => "error",
    "titulo" => "Error de Registro",
    "mensaje" => "No se pudieron procesar los datos correctamente.",
    "icon" => "error"
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $first_name = isset($_POST['first_name']) ? trim($_POST['first_name']) : '';
    $last_name = isset($_POST['last_name']) ? trim($_POST['last_name']) : '';
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);

    // Validación interna de campos obligatorios
    if (empty($username) || empty($email) || empty($password)) {
        $response["mensaje"] = "Los campos Usuario, Correo y Contraseña son obligatorios.";
        echo json_encode($response);
        exit();
    }

    // =========================================================================
    // VALIDACIÓN: Verificar únicamente que el USUARIO no se repita
    // =========================================================================
    $check_user = $conn->prepare("SELECT id FROM auth_user WHERE username = ? LIMIT 1");
    $check_user->bind_param("s", $username);
    $check_user->execute();
    $result = $check_user->get_result();
    
    if ($result->num_rows > 0) {
        $response["mensaje"] = "El nombre de usuario '$username' ya se encuentra registrado. Elige otro.";
        $check_user->close();
        echo json_encode($response);
        exit();
    }
    $check_user->close();

    // =========================================================================
    // PREPARACIÓN DE VALORES FIJOS (Formato Django / auth_user)
    // =========================================================================
    // Hashear la contraseña de forma segura con BCRYPT
    $password_hashed = password_hash($password, PASSWORD_BCRYPT);

    // Generar formato preciso de fecha y microsegundos: Y-m-d H:i:s.u
    $t = microtime(true);
    $micro = sprintf("%06d", ($t - floor($t)) * 1000000);
    $fecha_actual_completa = date('Y-m-d H:i:s', (int)$t) . '.' . $micro;

    // Banderas de estado del usuario (Valores fijos en 1)
    $is_superuser = 1;
    $is_staff = 1;
    $is_active = 1;

    // Executar la inserción limpia en la base de datos
    $stmt = $conn->prepare("INSERT INTO auth_user (username, first_name, last_name, email, password, last_login, is_superuser, is_staff, is_active, date_joined) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    
    $stmt->bind_param(
        "ssssssiiis", 
        $username, 
        $first_name, 
        $last_name, 
        $email, 
        $password_hashed, 
        $fecha_actual_completa, // last_login
        $is_superuser, 
        $is_staff, 
        $is_active, 
        $fecha_actual_completa  // date_joined
    );
    
    if ($stmt->execute()) {
        // AQUÍ ESTÁ EL CAMBIO: No destruimos la sesión, solo devolvemos éxito absoluto
        $response["status"] = "success";
        $response["titulo"] = "¡Registro Exitoso!";
        $response["mensaje"] = "El usuario se ha creado correctamente.";
        $response["icon"] = "success";
    } else {
        $response["mensaje"] = "Error al insertar en la base de datos: " . $stmt->error;
    }
    $stmt->close();
}

echo json_encode($response);
exit();
?>