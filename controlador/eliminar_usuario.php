<?php
// 1. Inicializar la sesión para poder leer $_SESSION['id'] y actualizar el último acceso
session_start(); 

// 2. Incluir la conexión con la variable de base de datos real ($conn)
require_once '../conexion/conexion.php'; 

// Actualizar el último acceso
$_SESSION['ultimo_acceso'] = time();

// Forzamos al navegador y a jQuery a saber que responderemos puramente en formato JSON
header('Content-Type: application/json');

// Declaramos la estructura base de la respuesta en caso de cualquier fallo imprevisto
$response = [
    "status" => "error",
    "titulo" => "Error de Eliminación",
    "mensaje" => "No se proporcionó un ID válido.",
    "icon" => "error",
    "redireccionar" => "usuarios"
];

if (!empty($_GET["id"])) {
    // Convertimos ambos IDs a enteros de forma explícita para evitar fallos en el ===
    $id_usuario_a_eliminar = (int)$_GET["id"];
    $id_sesion = isset($_SESSION["id"]) ? (int)$_SESSION["id"] : 0;
    
    // =========================================================================
    // 1. VALIDACIÓN: Verificar si tiene registros vinculados
    // =========================================================================

    // ---------- VALIDAR EN appSIP_docente ----------
    $check_docente = $conn->prepare("
        SELECT COUNT(*) as total 
        FROM appSIP_docente 
        WHERE user_id = ?
    ");
    $check_docente->bind_param("i", $id_usuario_a_eliminar);
    $check_docente->execute();
    $res_docente = $check_docente->get_result()->fetch_assoc();
    $check_docente->close();


    // ---------- VALIDAR EN appsip_monitoreo (CON PARÉNTESIS EXTERNOS) ----------
    // Asegúrate de poner el nombre exacto de la tabla con sus mayúsculas/minúsculas
    $check_monitoreo = $conn->prepare("
        SELECT COUNT(*) as total 
        FROM appSIP_monitoreo 
        WHERE (registro_usuario = ? OR actualizacion_usuarioD = ? OR actualizacion_usuarioM = ?)
    ");

    $check_monitoreo->bind_param(
        "iii",
        $id_usuario_a_eliminar,
        $id_usuario_a_eliminar,
        $id_usuario_a_eliminar
    );

    $check_monitoreo->execute();
    $res_monitoreo = $check_monitoreo->get_result()->fetch_assoc();
    $check_monitoreo->close();


    // ---------- VALIDACIÓN GENERAL ----------
    if ($res_docente['total'] > 0 || $res_monitoreo['total'] > 0) {

        $response["titulo"] = "No se puede eliminar";
        $response["mensaje"] = "No es posible eliminar este usuario porque existen registros asociados en docente o monitoreo.";
        $response["icon"] = "error";
        $response["status"] = "error";

    } else {

        // =========================================================================
        // 2. SI NO TIENE REGISTROS ASOCIADOS, EVALUAMOS Y ELIMINAMOS
        // =========================================================================

        $es_auto_eliminacion = ($id_sesion === $id_usuario_a_eliminar);

        $eliminar_usuario = $conn->prepare("
            DELETE FROM auth_user 
            WHERE id = ?
        ");

        $eliminar_usuario->bind_param("i", $id_usuario_a_eliminar);

        $ejecucion_exitosa = $eliminar_usuario->execute();

        if ($ejecucion_exitosa) {

            $response["status"] = "success";
            $response["icon"] = "success";
            $response["titulo"] = "¡Éxito!";

            if ($es_auto_eliminacion) {

                $response["mensaje"] = "¡Tu cuenta ha sido eliminada con éxito! Serás redirigido al login.";
                $response["redireccionar"] = "login";

                session_destroy();

            } else {

                $response["mensaje"] = "Usuario eliminado con éxito.";
                $response["redireccionar"] = "usuarios";
            }

        } else {

            $response["mensaje"] = "Error al eliminar el usuario: " . $eliminar_usuario->error;
            $response["status"] = "error";
            $response["icon"] = "error";
        }

        $eliminar_usuario->close();
    }
}

// Convertimos el arreglo asociativo de PHP a una cadena JSON limpia y la imprimimos
echo json_encode($response);
exit();
?>