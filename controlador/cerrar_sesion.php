<?php
require "../conexion/conexion.php"; // Asegúrate de que la ruta sea correcta

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Si es un cierre automático, verificamos el "token de vida"
if (isset($_GET['auto'])) {
    // Si la página se cargó hace menos de 3 segundos, es muy probable que sea un F5 
    // que el JS no detectó a tiempo. Ignoramos.
    if (isset($_SESSION['ultimo_acceso']) && (time() - $_SESSION['ultimo_acceso'] < 0.5)) {
        http_response_code(204);
        exit(); 
    }
}

if (isset($_SESSION["id"])) { // Verifica si la sesión está activa
    $id_usuario = $_SESSION["id"];
    $fecha_hora_salida = date("Y-m-d H:i:s");

    /*
    // Consulta para obtener el último id_historial del usuario
    $sql_select = "SELECT idhistorial FROM historial_logeo WHERE id_usuario = ? ORDER BY idhistorial DESC LIMIT 1";
    $stmt_select = $conexion->prepare($sql_select);

    if ($stmt_select) {
        $stmt_select->bind_param("i", $id_usuario);
        $stmt_select->execute();
        $stmt_select->bind_result($id_historial);

        if ($stmt_select->fetch()) {
            $stmt_select->close();

            // Actualizar la fecha_hora_salida en el último registro encontrado
            $sql_update = "UPDATE historial_logeo SET fecha_hora_salida = ? WHERE idhistorial = ?";
            $stmt_update = $conexion->prepare($sql_update);

            if ($stmt_update) {
                $stmt_update->bind_param("si", $fecha_hora_salida, $id_historial);
                $stmt_update->execute();

                // Verificar si se realizó la actualización
                if ($stmt_update->affected_rows > 0) {
                    // Si la actualización fue exitosa
                    echo "Fecha y hora de salida actualizada correctamente.";
                } else {
                    // Si no se actualizó ningún registro
                    echo "No se actualizó ningún registro. Verifique si el id_historial es correcto.";
                }
                $stmt_update->close();
            } else {
                die("Error en la consulta de actualización: " . $conexion->error);
            }
        } else {
            $stmt_select->close();
            die("No se encontraron registros de historial para este usuario.");
        }
    } else {
        die("Error en la consulta de selección: " . $conexion->error);
    } */

    // 2. Limpiar todas las variables de sesión
    $_SESSION = array();

    // 3. Borrar la cookie de sesión en el navegador
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }

    // 4. Destruir la sesión
    session_destroy();
    
    // 5. ¿Cómo redirigir?
    // Si la petición viene de JS (sendBeacon), no redirigimos, solo salimos.
    // Si viene de un clic normal en un enlace, mandamos al login.
    if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) || $_SERVER['REQUEST_METHOD'] === 'POST') {
        exit();
    } else {
        header("Location: ../login.php");
        exit();
    }
} else {
    // Si no hay sesión iniciada, redirige a la página de inicio de sesión
    header("Location: ../login.php");
    exit();
}
?>
