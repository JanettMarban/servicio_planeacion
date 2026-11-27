<?php
session_start();
require_once '../conexion/conexion.php';

// 1. Capturar ID del programa y nuevos valores
$id = intval($_POST['id']);
$programa = trim($_POST['programa_educativo']); 
$horas = intval($_POST['numero_horas']);

// 2. OBTENER EL docente_id DESDE LA TABLA (Seguridad total)
// Hacemos un SELECT previo porque no podemos confiar en que el POST traiga el docente_id correcto
$stmt_find = $conn->prepare("SELECT docente_id FROM appSIP_programas WHERE id = ?");
$stmt_find->bind_param("i", $id);
$stmt_find->execute();
$res_find = $stmt_find->get_result();
$data_programa = $res_find->fetch_assoc();

if ($data_programa && !empty($programa)) {
    $docente_id = $data_programa['docente_id'];

    // 3. ACTUALIZAR EL PROGRAMA
    $sql = "UPDATE appSIP_programas SET programa_educativo = ?, numero_horas = ? WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sii", $programa, $horas, $id);
    
    if ($stmt->execute()) {
        
        // 4. ACTUALIZAR MONITOREO
        $user_id = $_SESSION["id"];
        $fecha_registro = date("Y-m-d H:i:s");
        $sql_updateM = "UPDATE appSIP_monitoreo SET actualizacion_usuarioM = ?, fecha_actualizacionM = ? WHERE id_docente = ?";
        $stmt_m = $conn->prepare($sql_updateM);
        $stmt_m->bind_param("isi", $user_id, $fecha_registro, $docente_id);
        $stmt_m->execute();

        // 5. RECALCULAR ÁREA ACADÉMICA SOLO DEL DOCENTE ACTUAL
        $sqlArea = "UPDATE appSIP_docente d
        JOIN (
            SELECT docente_id, area_academica
            FROM (
                SELECT 
                    docente_id, 
                    area_academica,
                    SUM(total_horas_programa) as total_area,
                    ROW_NUMBER() OVER (
                        PARTITION BY docente_id 
                        ORDER BY SUM(total_horas_programa) DESC, area_academica ASC
                    ) AS rn
                FROM (
                    SELECT 
                        p.docente_id,
                        p.numero_horas AS total_horas_programa,
                        CASE
                            WHEN p.programa_educativo IN ('Licenciatura en Biología', 'Maestría en Ciencias en Biodiversidad y Conservación', 'Maestría en Gestión Ambiental', 'Doctorado en Ciencias en Biodiversidad y Conservación') THEN 'B'
                            WHEN p.programa_educativo IN ('Licenciatura en Minero Metalúrgica', 'Licenciatura en Geología Ambiental', 'Ingeniería de Materiales', 'Maestría en Ciencias de los Materiales', 'Doctorado (Directo) ciencias de los Materiales', 'Doctorado (Tradicional) en Ciencias de los Materiales') THEN 'CTyM'
                            WHEN p.programa_educativo IN ('Licenciatura en Ciencias Computacionales', 'Licenciatura en Ingeniería en Telecomunicaciones', 'Licenciatura en Ingeniería Electrónica', 'Ingeniería en Control Automático y Robótica', 'Maestría en Tecnologías de la Información para la Educación', 'Maestría en Ciencias en Computación Avanzada y Electrónica', 'Maestría en Ciencias en Automatización y Control', 'Maestría en Internet de las Cosas', 'Doctorado en Ciencias en Automatización y Control', 'Doctorado en Ciencias Computacionales') THEN 'CyE'
                            WHEN p.programa_educativo IN ('Licenciatura en Arquitectura', 'Ingeniería Industrial', 'Licenciatura en Ingeniería Civil', 'Maestría en Ciencias en Ingeniería Industrial', 'Doctorado en Ciencias de Ingeniería Industrial', 'Doctorado en Ciencias de Ingeniería con Énfasis en Análisis y Modelación de Sistemas') THEN 'IyA'
                            WHEN p.programa_educativo IN ('Licenciatura en Física y tecnología Avanzada', 'Licenciatura en Matemáticas Aplicadas', 'Maestría en Matemáticas', 'Maestría en Física y Tecnología Avanzada', 'Maestría en Ciencias en Matemáticas y su Didáctica') THEN 'MyF'
                            WHEN p.programa_educativo IN ('Licenciatura en Química', 'Licenciatura en Química de Alimentos', 'Maestría en Química', 'Doctorado en Ciencias Ambientales', 'Doctorado (Directo) ciencias Ambientales', 'Doctorado (Directo) Química', 'Doctorado en Química (Tradicional)') THEN 'Q'
                            ELSE 'DES'
                        END AS area_academica
                    FROM appSIP_programas p
                    JOIN appSIP_docente d2 ON d2.id = p.docente_id
                    WHERE d2.docencia = 1 
                    AND d2.estado = 1
                    AND d2.area_Academica <> 'DES'
                    AND d2.puesto = 'PXA'
                    AND p.docente_id = ?
                ) sub_clasificacion
                GROUP BY docente_id, area_academica
            ) x
            WHERE rn = 1
        ) t ON d.id = t.docente_id
        SET d.area_Academica = t.area_academica
        WHERE d.estado = 1 
        AND d.docencia = 1
        AND d.puesto = 'PXA'
        AND d.id = ?";

        $stmt_area = $conn->prepare($sqlArea);
        $stmt_area->bind_param("ii", $docente_id, $docente_id);
        $stmt_area->execute();

        echo json_encode(['status' => 'success']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Error al actualizar programa']);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Programa no encontrado o datos inválidos']);
}
?>