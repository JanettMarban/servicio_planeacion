<?php
session_start();
include "../conexion/conexion.php"; // Asegúrate de tener tu conexión aquí

if (!empty($_POST)) {
    // 1. Obtener ID del usuario de la sesión y fecha actual
    $user_id = $_SESSION["id"];
    $fecha_registro = date("Y-m-d");
    $fecha_registro2 = date("Y-m-d H:i:s");

    // 2. Recoger datos generales del docente
    $nombre = $_POST['nombre'];
    $ap_paterno = $_POST['apellido_paterno'];
    $ap_materno = $_POST['apellido_materno'];
    $fecha_nac = $_POST['fecha_nacimiento'];
    $rfc = $_POST['rfc'];
    $no_empleado = $_POST['no_empleado'];
    $genero = $_POST['genero'];
    $area = $_POST['area_academica'];
    $estado = ($_POST['estado'] == "Activo") ? 1 : 0;
    $grado = $_POST['grado'];
    $puesto = $_POST['tipo_contratacion']; // Mapeado a 'puesto' en tu DB
    $fecha_ingreso = $_POST['fecha_ingreso'];
    $cuerpo_ac = $_POST['cuerpo_academico'];
    $linea_inv = $_POST['linea_investigacion'];
    $grupo_inv = $_POST['grupo_investigacion'];
    
    // Activadores (1 si el checkbox se marcó, 0 si no)
    $docencia = isset($_POST['docencia_act']) ? 1 : 0;
    $prodep_v = isset($_POST['prodep_act']) ? 1 : 0;
    $snii_v = isset($_POST['snii_act']) ? 1 : 0;

    // Iniciar Transacción para evitar registros huérfanos
    $conn->begin_transaction();

    try {
        // --- INSERTAR EN appSIP_docente ---
        $sql_docente = "INSERT INTO appSIP_docente (nombre, apellido_paterno, apellido_materno, fecha_nacimiento, rfc, no_empleado, genero, area_Academica, estado, grado, puesto, fecha_ingreso, registrado, user_id, docencia, cuerpo_academico, linea_investigacion, grupo_investigacion) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $conn->prepare($sql_docente);
        $stmt->bind_param("ssssssssissssiisss", $nombre, $ap_paterno, $ap_materno, $fecha_nac, $rfc, $no_empleado, $genero, $area, $estado, $grado, $puesto, $fecha_ingreso, $fecha_registro, $user_id, $docencia, $cuerpo_ac, $linea_inv, $grupo_inv);
        $stmt->execute();
        
        $docente_id = $conn->insert_id; // Obtenemos el ID recién creado

        // --- Agregamos tabla a monitorreo ---
        $sql_otra = "INSERT INTO appSIP_monitoreo (id_docente, registro_usuario, fecha_registro, actualizacion_usuarioD, fecha_actualizacionD, actualizacion_usuarioM, fecha_actualizacionM) VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt_o = $conn->prepare($sql_otra);
        $stmt_o->bind_param("iisisis", $docente_id, $user_id, $fecha_registro2, $user_id, $fecha_registro, $user_id, $fecha_registro);
        $stmt_o->execute();

        // --- INSERTAR EN appSIP_prodep SOLO SI ESTÁ ACTIVADO ---
        if ($prodep_v == 1) {
            $f_ini_pro = !empty($_POST['f_ini_pro']) ? $_POST['f_ini_pro'] : null;
            $f_ter_pro = !empty($_POST['f_ter_pro']) ? $_POST['f_ter_pro'] : null;

            if (!$f_ini_pro || !$f_ter_pro) {
                throw new Exception("Debes llenar todos los campos de PRODEP.");
            }

            $sql_prodep = "INSERT INTO appSIP_prodep (prodep, fecha_iniciopro, fecha_terminopro, investigadorp_id) VALUES (?, ?, ?, ?)";
            $stmt_p = $conn->prepare($sql_prodep);
            $stmt_p->bind_param("issi", $prodep_v, $f_ini_pro, $f_ter_pro, $docente_id);
            $stmt_p->execute();
        }

        // --- INSERTAR EN appSIP_snii SOLO SI ESTÁ ACTIVADO ---
        if ($snii_v == 1) {
            $cat_snii = $_POST['snii_categoria'] ?? null;
            $f_ini_snii = !empty($_POST['f_ini_snii']) ? $_POST['f_ini_snii'] : null;
            $f_ter_snii = !empty($_POST['f_ter_snii']) ? $_POST['f_ter_snii'] : null;

            if (!$cat_snii || !$f_ini_snii || !$f_ter_snii) {
                throw new Exception("Debes llenar todos los campos de SNII.");
            }

            $sql_snii = "INSERT INTO appSIP_snii (catonivel, fecha_iniciosnii, fecha_terminosnii, investigadors_id, snii) VALUES (?, ?, ?, ?, ?)";
            $stmt_s = $conn->prepare($sql_snii);
            $stmt_s->bind_param("sssii", $cat_snii, $f_ini_snii, $f_ter_snii, $docente_id, $snii_v);
            $stmt_s->execute();
        }

        // --- INSERTAR EN appSIP_programas (Carga Académica) ---
        if ($docencia == 1) {
            if (empty($_POST['programa']) || empty($_POST['horas'])) {
                throw new Exception("Debes agregar al menos un programa académico.");
            }

            $programas = $_POST['programa'];
            $horas = $_POST['horas'];

            $sql_prog = "INSERT INTO appSIP_programas (programa_educativo, numero_horas, docente_id) VALUES (?, ?, ?)";
            $stmt_pr = $conn->prepare($sql_prog);

            for ($i = 0; $i < count($programas); $i++) {
                $stmt_pr->bind_param("sii", $programas[$i], $horas[$i], $docente_id);
                $stmt_pr->execute();
            }
        }

        // Si todo salió bien, confirmar cambios
        $_SESSION['ultimo_acceso'] = time();
        
        $conn->commit();
        echo "
        <!DOCTYPE html>
        <html>
        <head>
            <script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>
        </head>
        <body>
            <script>
                Swal.fire({
                    icon: 'success',
                    title: '¡Registro exitoso!',
                    text: 'El docente ha sido guardado correctamente.',
                    confirmButtonColor: '#3085d6',
                    confirmButtonText: 'Aceptar'
                }).then((result) => {
                    if (result.isConfirmed) {
                        window.location.href='../registrar.php';
                    }
                });
            </script>
        </body>
        </html>";

    } catch (Exception $e) {
        // Si hay error, deshacer todo
        $conn->rollback();
        echo "
        <!DOCTYPE html>
        <html>
        <head>
            <script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>
        </head>
        <body>
            <script>
                Swal.fire({
                    icon: 'error',
                    title: 'Error de validación',
                    text: '" . addslashes($e->getMessage()) . "',
                    confirmButtonText: 'Regresar'
                }).then((result) => {
                    window.history.back(); // Esto te regresa al formulario con tus datos
                });
            </script>
        </body>
        </html>";
    }
}
?>