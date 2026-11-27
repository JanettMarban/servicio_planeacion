<?php
session_start();
require_once '../conexion/conexion.php';

// Validar entrada
$id = isset($_POST['id']) ? intval($_POST['id']) : 0;
if ($id === 0) {
    echo json_encode(['status' => 'error', 'message' => 'ID no válido']);
    exit;
}

// 1. Obtener docente_id antes de borrar
$stmt_get = $conn->prepare("SELECT docente_id FROM appSIP_programas WHERE id = ?");
$stmt_get->bind_param("i", $id);
$stmt_get->execute();
$res = $stmt_get->get_result();
$data = $res->fetch_assoc();

if (!$data) {
    echo json_encode(['status' => 'error', 'message' => 'Programa no encontrado']);
    exit;
}
$docente_id = $data['docente_id'];

// 2. Eliminar el programa
$stmt_del = $conn->prepare("DELETE FROM appSIP_programas WHERE id = ?");
$stmt_del->bind_param("i", $id);
$stmt_del->execute();

// 3. Contar programas restantes
$stmt_count = $conn->prepare("SELECT COUNT(*) as total FROM appSIP_programas WHERE docente_id = ?");
$stmt_count->bind_param("i", $docente_id);
$stmt_count->execute();
$total = $stmt_count->get_result()->fetch_assoc()['total'];

// 4. Actualizar monitoreo (Registro de auditoría)
$user_id = $_SESSION["id"];
$fecha_registro = date("Y-m-d H:i:s");
$stmt_m = $conn->prepare("UPDATE appSIP_monitoreo SET actualizacion_usuarioM = ?, fecha_actualizacionM = ? WHERE id_docente = ?");
$stmt_m->bind_param("isi", $user_id, $fecha_registro, $docente_id);
$stmt_m->execute();

// 5. Lógica de actualización de Docencia y Área
if ($total == 0) {
    // Si no tiene programas, forzamos docencia a 0 y área a DES
    $stmt_upd = $conn->prepare("UPDATE appSIP_docente SET docencia = 0, area_Academica = 'DES' WHERE id = ?");
    $stmt_upd->bind_param("i", $docente_id);
    $stmt_upd->execute();
} else {
    // Si aún tiene programas, ejecutamos tu lógica de cálculo de área predominante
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
}

echo json_encode(['status'=>'success', 'total_restante' => $total]);
?>