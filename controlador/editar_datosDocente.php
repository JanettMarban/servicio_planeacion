<?php
session_start();
require_once '../conexion/conexion.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $id = intval($_POST['id']);
    // 1. Guardamos el ID de quien está logueado (el que hace el cambio)
    $id_usuario_sesion = $_SESSION["id"]; 

    // =========================
    // DATOS GENERALES
    // =========================
    $nombre = $_POST['nombre'];
    $apellido_paterno = $_POST['apellido_paterno'];
    $apellido_materno = $_POST['apellido_materno'];
    $fecha_nacimiento = $_POST['fecha_nacimiento'];
    $rfc = $_POST['rfc'];
    $no_empleado = intval($_POST['no_empleado']);
    $genero = $_POST['genero'];
    $area_Academica = $_POST['area_Academica'];
    $cuerpo_academico = $_POST['cuerpo_academico'];
    $linea_investigacion = $_POST['linea_investigacion'];
    $grupo_investigacion = $_POST['grupo_investigacion'];
    $grado = $_POST['grado'];
    $puesto = $_POST['puesto'];
    $fecha_ingreso = $_POST['fecha_ingreso'];

    $estado = ($_POST['estado'] == 'Activo') ? 1 : 0;

    // =========================
    // CAMPOS QUE NO SE MODIFICAN
    // =========================
    $sqlActual = "SELECT user_id, docencia FROM appSIP_docente WHERE id = ?";
    $stmtActual = $conn->prepare($sqlActual);
    $stmtActual->bind_param("i", $id);
    $stmtActual->execute();
    $resActual = $stmtActual->get_result();
    $actual = $resActual->fetch_assoc();

    // 2. Usamos nombres distintos para no borrar la sesión
    $docente_user_id = $actual['user_id'];
    $docencia = $actual['docencia'];

    // =========================
    // UPDATE DOCENTE
    // =========================
    $sql = "UPDATE appSIP_docente SET
        nombre = ?, apellido_paterno = ?, apellido_materno = ?, fecha_nacimiento = ?,
        rfc = ?, no_empleado = ?, genero = ?, area_Academica = ?, estado = ?,
        grado = ?, puesto = ?, fecha_ingreso = ?, user_id = ?, docencia = ?,
        cuerpo_academico = ?, linea_investigacion = ?, grupo_investigacion = ?
        WHERE id = ?";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param(
        "sssssississsiisssi",
        $nombre, $apellido_paterno, $apellido_materno, $fecha_nacimiento,
        $rfc, $no_empleado, $genero, $area_Academica, $estado,
        $grado, $puesto, $fecha_ingreso, $docente_user_id, $docencia,
        $cuerpo_academico, $linea_investigacion, $grupo_investigacion, $id
    );
    $stmt->execute();

    // =========================
    // LÓGICA PRODEP
    // =========================
    $prodep_v = isset($_POST['prodep']) ? 1 : 0;

    if ($prodep_v == 1) {
        $f_ini_pro = $_POST['fecha_iniciopro'];
        $f_ter_pro = $_POST['fecha_terminopro'];

        // Verificamos si ya existe registro
        $checkP = $conn->prepare("SELECT id FROM appSIP_prodep WHERE investigadorp_id = ?");
        $checkP->bind_param("i", $id);
        $checkP->execute();
        $resP = $checkP->get_result();

        if ($resP->num_rows > 0) {
            // ACTUALIZAR información existente
            $sqlUpP = "UPDATE appSIP_prodep SET prodep = 1, fecha_iniciopro = ?, fecha_terminopro = ? WHERE investigadorp_id = ?";
            $stmtUpP = $conn->prepare($sqlUpP);
            $stmtUpP->bind_param("ssi", $f_ini_pro, $f_ter_pro, $id);
            $stmtUpP->execute();
        } else {
            // INSERTAR nuevo registro
            $sqlInP = "INSERT INTO appSIP_prodep (prodep, fecha_iniciopro, fecha_terminopro, investigadorp_id) VALUES (1, ?, ?, ?)";
            $stmtInP = $conn->prepare($sqlInP);
            $stmtInP->bind_param("ssi", $f_ini_pro, $f_ter_pro, $id);
            $stmtInP->execute();
        }
    } else {
        // ELIMINAR si se apagó el switch
        $sqlDelP = "DELETE FROM appSIP_prodep WHERE investigadorp_id = ?";
        $stmtDelP = $conn->prepare($sqlDelP);
        $stmtDelP->bind_param("i", $id);
        $stmtDelP->execute();
    }

    // =========================
    // LÓGICA SNII
    // =========================
    $snii_v = isset($_POST['snii']) ? 1 : 0;

    if ($snii_v == 1) {
        $cat_snii = $_POST['catonivel'];
        $f_ini_snii = $_POST['fecha_iniciosnii'];
        $f_ter_snii = $_POST['fecha_terminosnii'];

        $checkS = $conn->prepare("SELECT id FROM appSIP_snii WHERE investigadors_id = ?");
        $checkS->bind_param("i", $id);
        $checkS->execute();
        $resS = $checkS->get_result();

        if ($resS->num_rows > 0) {
            // ACTUALIZAR
            $sqlUpS = "UPDATE appSIP_snii SET snii = 1, catonivel = ?, fecha_iniciosnii = ?, fecha_terminosnii = ? WHERE investigadors_id = ?";
            $stmtUpS = $conn->prepare($sqlUpS);
            $stmtUpS->bind_param("sssi", $cat_snii, $f_ini_snii, $f_ter_snii, $id);
            $stmtUpS->execute();
        } else {
            // INSERTAR
            $sqlInS = "INSERT INTO appSIP_snii (snii, catonivel, fecha_iniciosnii, fecha_terminosnii, investigadors_id) VALUES (1, ?, ?, ?, ?)";
            $stmtInS = $conn->prepare($sqlInS);
            $stmtInS->bind_param("sssi", $cat_snii, $f_ini_snii, $f_ter_snii, $id);
            $stmtInS->execute();
        }
    } else {
        // ELIMINAR
        $sqlDelS = "DELETE FROM appSIP_snii WHERE investigadors_id = ?";
        $stmtDelS = $conn->prepare($sqlDelS);
        $stmtDelS->bind_param("i", $id);
        $stmtDelS->execute();
    }

    // =========================
    // MONITOREO (Log de auditoría)
    // =========================
    $fecha_actualizacion = date("Y-m-d H:i:s");
    $sql_m = "UPDATE appSIP_monitoreo SET actualizacion_usuarioD = ?, fecha_actualizacionD = ? WHERE id_docente = ?";
    $stmt_m = $conn->prepare($sql_m);
    
    // 3. Usamos $id_usuario_sesion para registrar al autor real del cambio
    $stmt_m->bind_param("isi", $id_usuario_sesion, $fecha_actualizacion, $id);
    $stmt_m->execute();

    echo json_encode(['status' => 'success', 'message' => 'Datos actualizados correctamente']);
    exit();
}
?>