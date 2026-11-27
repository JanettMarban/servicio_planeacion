<?php
// ============================================================================
// SISTEMA DE PLANEACIÓN - IMPORTACIÓN GENERAL DE DOCENTES (VERSIÓN DEFINITIVA)
// ============================================================================

// 1. Habilitar visualización de errores para diagnóstico local
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// 2. Control de sesión del sistema
session_start();
if (!isset($_SESSION["id"])) {
    header("Location: ../login.php");
    exit();
}

// 3. Inicialización de dependencias y base de datos
require_once "../conexion/conexion.php"; 
require_once "../vendor/autoload.php"; 

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date;

$user_id = $_SESSION["id"];
$fecha_actual = date('Y-m-d');           // Formato DATE (YYYY-MM-DD)
$fecha_hora_actual = date('Y-m-d H:i:s'); // Formato DATETIME (YYYY-MM-DD HH:MM:SS) para monitoreo

$actualizados = 0;
$nuevos = 0;

if (isset($_POST['btn_importar']) && isset($_FILES['archivo_excel'])) {
    $archivoTmp = $_FILES['archivo_excel']['tmp_name'];

    try {
        if (empty($archivoTmp)) {
            throw new Exception("No se pudo cargar el archivo temporal. Verifique el límite de subida.");
        }

        $spreadsheet = IOFactory::load($archivoTmp);
        $sheet = $spreadsheet->getActiveSheet();
        $rows = $sheet->toArray(null, true, true, true);

        if (count($rows) < 2) {
            throw new Exception("El archivo de Excel no contiene filas de datos.");
        }

        // --- MAPEO DE CABECERAS POR PALABRAS CLAVE ESTRICTAS ---
        // Evitamos que 'Fecha de Inicio de Vigencia SNII' se confunda con 'Fecha ingreso'
        $headers = [];
        foreach ($rows[1] as $letraColumna => $nombreCabecera) {
            $original = trim((string)$nombreCabecera);
            
            if ($original === 'RFC') $headers['rfc'] = $letraColumna;
            if ($original === 'No. empleado') $headers['noempleado'] = $letraColumna;
            if ($original === 'Nombre') $headers['nombre'] = $letraColumna;
            if ($original === 'Apellido Paterno') $headers['apellidopaterno'] = $letraColumna;
            if ($original === 'Apellido Materno') $headers['apellidomaterno'] = $letraColumna;
            if ($original === 'Genero') $headers['genero'] = $letraColumna;
            if ($original === 'Área Academica') $headers['areaacademica'] = $letraColumna;
            if ($original === 'Cuerpo Académico') $headers['cuerpoacademico'] = $letraColumna;
            if ($original === 'Línea de Investigación') $headers['lineadeinvestigacion'] = $letraColumna;
            if ($original === 'Grupo de Investigación') $headers['grupodeinvestigacion'] = $letraColumna;
            if ($original === 'Tipo de contratación') $headers['tipodecontratacion'] = $letraColumna;
            if ($original === 'Grado') $headers['grado'] = $letraColumna;
            if ($original === 'Estado') $headers['estado'] = $letraColumna;
            
            if ($original === 'Fecha ingreso') $headers['fechaingreso'] = $letraColumna;
            if ($original === 'Fecha de nacimiento') $headers['fechadenacimiento'] = $letraColumna;
            
            if ($original === 'SNII') $headers['snii'] = $letraColumna;
            if ($original === 'Categoría SNII') $headers['categoriasnii'] = $letraColumna;
            if ($original === 'Fecha de Inicio de Vigencia SNII') $headers['fechadeiniciodevigenciasnii'] = $letraColumna;
            if ($original === 'Fecha de Termino de Vigencia SNII') $headers['fechadeterminodevigenciasnii'] = $letraColumna;
            
            if ($original === 'PRODEP') $headers['prodep'] = $letraColumna;
            if ($original === 'Fecha de Inicio de Vigencia Prodep') $headers['fechadeiniciodevigenciaprodep'] = $letraColumna;
            if ($original === 'Fecha de Termino de Vigencia Prodep') $headers['fechadeterminodevigenciaprodep'] = $letraColumna;
        }

        // Verificar columnas mínimas obligatorias antes de operar
        if (!isset($headers['rfc']) || !isset($headers['noempleado']) || !isset($headers['fechaingreso'])) {
            throw new Exception("El archivo Excel no cuenta con las columnas exactas requeridas ('RFC', 'No. empleado', 'Fecha ingreso').");
        }

        if (!isset($conn) || $conn->connect_error) {
            throw new Exception("Error interno: La conexión a la base de datos falló.");
        }

        // Iniciar transacción SQL para proteger la base de datos
        $conn->begin_transaction(); 

        $formatearFecha = function($valor) {

            // Vacío
            if ($valor === null || $valor === '') {
                return null;
            }

            // Si PhpSpreadsheet ya lo detectó como fecha
            if ($valor instanceof DateTime) {
                return $valor->format('Y-m-d');
            }

            // Limpiar
            $valor = trim((string)$valor);

            // Valores inválidos
            if (
                $valor === '' ||
                strtolower($valor) === 'ninguna' ||
                $valor === '-' ||
                $valor === '0'
            ) {
                return null;
            }

            // SOLO año (ej: 2011)
            if (preg_match('/^\d{4}$/', $valor)) {
                return $valor . '-01-01';
            }

            // Serial de Excel
            if (is_numeric($valor) && (float)$valor > 30000) {
                try {
                    return Date::excelToDateTimeObject($valor)->format('Y-m-d');
                } catch (Exception $e) {
                    return null;
                }
            }

            // Formato con diagonales
            if (preg_match('/^\d{1,2}\/\d{1,2}\/\d{4}$/', $valor)) {

                $partes = explode('/', $valor);

                $p1 = (int)$partes[0];
                $p2 = (int)$partes[1];
                $anio = (int)$partes[2];

                // Detectar automáticamente formato
                if ($p1 > 12) {
                    // dd/mm/yyyy
                    $dia = $p1;
                    $mes = $p2;
                } else {
                    // mm/dd/yyyy (Google Forms)
                    $mes = $p1;
                    $dia = $p2;
                }

                return sprintf('%04d-%02d-%02d', $anio, $mes, $dia);
            }

            // Formato yyyy-mm-dd
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $valor)) {
                return $valor;
            }

            // Último intento
            $timestamp = strtotime($valor);

            if ($timestamp !== false) {
                return date('Y-m-d', $timestamp);
            }

            return null;
        };

        // 4. Ciclo principal de procesamiento de filas
        foreach ($rows as $index => $row) {
            if ($index == 1) continue; // Saltar fila de cabeceras

            $rfc         = trim((string)($row[$headers['rfc']] ?? ''));
            $no_empleado = trim((string)($row[$headers['noempleado']] ?? ''));

            // Omitir celdas vacías al final del archivo
            if (empty($rfc) && empty($no_empleado)) continue;

            // Extracción de strings informativos
            $nombre              = trim((string)($row[$headers['nombre'] ?? ''] ?? ''));
            $apellido_paterno    = trim((string)($row[$headers['apellidopaterno'] ?? ''] ?? ''));
            $apellido_materno    = trim((string)($row[$headers['apellidomaterno'] ?? ''] ?? ''));
            $genero              = trim((string)($row[$headers['genero'] ?? ''] ?? ''));
            $area_academica      = trim((string)($row[$headers['areaacademica'] ?? ''] ?? ''));
            // --- TRADUCTOR DE ÁREAS ACADÉMICAS ---
            $mapaAreas = [
                'ÁREA ACADÉMICA DE BIOLOGÍA' => 'B',
                'AREA ACADÉMICA DE BIOLOGÍA' => 'B',
                'AREA ACADEMICA DE BIOLOGIA' => 'B',

                'ÁREA ACADÉMICA DE CIENCIAS DE LA TIERRA Y MATERIALES' => 'CTyM',
                'AREA ACADÉMICA DE CIENCIAS DE LA TIERRA Y MATERIALES' => 'CTyM',
                'AREA ACADEMICA DE CIENCIAS DE LA TIERRA Y MATERIALES' => 'CTyM',

                'ÁREA ACADÉMICA DE COMPUTACIÓN Y ELECTRÓNICA' => 'CyE',
                'AREA ACADÉMICA DE COMPUTACIÓN Y ELECTRÓNICA' => 'CyE',
                'AREA ACADEMICA DE COMPUTACION Y ELECTRONICA' => 'CyE',

                'ÁREA ACADÉMICA DE INGENIERÍA Y ARQUITECTURA' => 'IyA',
                'AREA ACADÉMICA DE INGENIERÍA Y ARQUITECTURA' => 'IyA',
                'AREA ACADEMICA DE INGENIERIA Y ARQUITECTURA' => 'IyA',

                'ÁREA ACADÉMICA DE MATEMÁTICAS Y FÍSICA' => 'MyF',
                'AREA ACADÉMICA DE MATEMÁTICAS Y FÍSICA' => 'MyF',
                'AREA ACADEMICA DE MATEMATICAS Y FISICA' => 'MyF',

                'ÁREA ACADÉMICA DE QUÍMICA' => 'Q',
                'AREA ACADÉMICA DE QUÍMICA' => 'Q',
                'AREA ACADEMICA DE QUIMICA' => 'Q',

                'INSTITUTO DE CIENCIAS BÁSICAS E INGENIERÍA' => 'DES',
                'INSTITUTO DE CIENCIAS BASICAS E INGENIERIA' => 'DES',

                'NINGUNA' => 'Ninguna'
            ];

            // Convertir a MAYÚSCULAS para evitar problemas
            $area_upper = mb_strtoupper(trim($area_academica), 'UTF-8');

            // Traducir
            $area_academica = $mapaAreas[$area_upper] ?? 'Ninguna';
            $cuerpo_academico    = trim((string)($row[$headers['cuerpoacademico'] ?? ''] ?? ''));
            $linea_investigacion = trim((string)($row[$headers['lineadeinvestigacion'] ?? ''] ?? ''));
            $grupo_investigacion = trim((string)($row[$headers['grupodeinvestigacion'] ?? ''] ?? ''));
            $puesto              = trim((string)($row[$headers['tipodecontratacion'] ?? ''] ?? '')); 
            $grado               = trim((string)($row[$headers['grado'] ?? ''] ?? ''));

            // Extracción y Formateo de Fechas (Formato DATE: YYYY-MM-DD)
            $fecha_nacimiento     = $formatearFecha($row[$headers['fechadenacimiento'] ?? ''] ?? '');
            $fecha_ingreso        = $formatearFecha($row[$headers['fechaingreso'] ?? ''] ?? '');
            $fecha_inicio_snii    = $formatearFecha($row[$headers['fechadeiniciodevigenciasnii'] ?? ''] ?? '');
            $fecha_termino_snii   = $formatearFecha($row[$headers['fechadeterminodevigenciasnii'] ?? ''] ?? '');
            $fecha_inicio_prodep  = $formatearFecha($row[$headers['fechadeiniciodevigenciaprodep'] ?? ''] ?? '');
            $fecha_termino_prodep = $formatearFecha($row[$headers['fechadeterminodevigenciaprodep'] ?? ''] ?? '');

            // Parche de seguridad para fechas nulas requeridas en BD
            if (empty($fecha_ingreso)) { $fecha_ingreso = $fecha_actual; }
            if (empty($fecha_nacimiento)) { $fecha_nacimiento = '1980-01-01'; }

            // Traductor lógico de Estado (Texto -> Int)
            $estado_excel = strtoupper(trim((string)($row[$headers['estado'] ?? ''] ?? '')));
            $estado       = ($estado_excel === 'ACTIVO') ? 1 : 0;

            // Lógica SNII / PRODEP
            $snii_excel   = strtoupper(trim((string)($row[$headers['snii'] ?? ''] ?? '')));
            $catonivel    = trim((string)($row[$headers['categoriasnii'] ?? ''] ?? ''));
            $tiene_snii   = ($snii_excel === 'SI' || $snii_excel === 'SÍ');

            $prodep_excel = strtoupper(trim((string)($row[$headers['prodep'] ?? ''] ?? '')));
            $tiene_prodep = ($prodep_excel === 'SI' || $prodep_excel === 'SÍ');

            // 5. Consultas a Base de Datos (Manejo de Transacciones)
            $sqlCheck = "SELECT id FROM appSIP_docente WHERE rfc = ? OR no_empleado = ?";
            $stmtCheck = $conn->prepare($sqlCheck);
            $stmtCheck->bind_param("ss", $rfc, $no_empleado);
            $stmtCheck->execute();
            $resultCheck = $stmtCheck->get_result();
            $docenteExistente = $resultCheck->fetch_assoc();
            $stmtCheck->close();

            if ($docenteExistente) {
                // =============================================================
                // CASO 1: EL DOCENTE YA EXISTE -> ACTUALIZACIÓN (UPDATE)
                // =============================================================
                $id_docente = $docenteExistente['id'];

                $sqlUpdDocente = "UPDATE appSIP_docente SET 
                    nombre = ?, apellido_paterno = ?, apellido_materno = ?, fecha_nacimiento = ?, 
                    genero = ?, area_Academica = ?, estado = ?, grado = ?, puesto = ?, 
                    fecha_ingreso = ?, cuerpo_academico = ?, linea_investigacion = ?, grupo_investigacion = ?
                    WHERE id = ?";
                
                $stmtUpd = $conn->prepare($sqlUpdDocente);
                $stmtUpd->bind_param("ssssssissssssi",
                    $nombre,
                    $apellido_paterno,
                    $apellido_materno,
                    $fecha_nacimiento,
                    $genero,
                    $area_academica,
                    $estado,
                    $grado,
                    $puesto,
                    $fecha_ingreso,
                    $cuerpo_academico,
                    $linea_investigacion,
                    $grupo_investigacion,
                    $id_docente
                );
                $stmtUpd->execute();
                $stmtUpd->close();

                // ACTUALIZACIÓN EN MONITOREO: Usa formato DATETIME (YYYY-MM-DD HH:MM:SS)
                $sqlUpdMonitoreo = "UPDATE appSIP_monitoreo SET 
                    actualizacion_usuarioD = ?, fecha_actualizacionD = ? 
                    WHERE id_docente = ?";
                $stmtUpdMon = $conn->prepare($sqlUpdMonitoreo);
                $stmtUpdMon->bind_param("isi", $user_id, $fecha_hora_actual, $id_docente);
                $stmtUpdMon->execute();
                $stmtUpdMon->close();

                // Manejo SNII Relacional (Fechas DATE)
                if ($tiene_snii) {
                    $stmtCheckSnii = $conn->prepare("SELECT id FROM appSIP_snii WHERE investigadors_id = ?");
                    $stmtCheckSnii->bind_param("i", $id_docente);
                    $stmtCheckSnii->execute();
                    $resSnii = $stmtCheckSnii->get_result()->fetch_assoc();
                    $stmtCheckSnii->close();

                    if ($resSnii) {
                        $stmtUpdSnii = $conn->prepare("UPDATE appSIP_snii SET catonivel = ?, fecha_iniciosnii = ?, fecha_terminosnii = ?, snii = 1 WHERE investigadors_id = ?");
                        $stmtUpdSnii->bind_param("sssi", $catonivel, $fecha_inicio_snii, $fecha_termino_snii, $id_docente);
                        $stmtUpdSnii->execute();
                        $stmtUpdSnii->close();
                    } else {
                        $stmtInsSnii = $conn->prepare("INSERT INTO appSIP_snii (catonivel, fecha_iniciosnii, fecha_terminosnii, investigadors_id, snii) VALUES (?, ?, ?, ?, 1)");
                        $stmtInsSnii->bind_param("sssi", $catonivel, $fecha_inicio_snii, $fecha_termino_snii, $id_docente);
                        $stmtInsSnii->execute();
                        $stmtInsSnii->close();
                    }
                } else {
                    $stmtDelSnii = $conn->prepare("DELETE FROM appSIP_snii WHERE investigadors_id = ?");
                    $stmtDelSnii->bind_param("i", $id_docente);
                    $stmtDelSnii->execute();
                    $stmtDelSnii->close();
                }

                // Manejo PRODEP Relacional (Fechas DATE)
                if ($tiene_prodep) {
                    $stmtCheckPro = $conn->prepare("SELECT id FROM appSIP_prodep WHERE investigadorp_id = ?");
                    $stmtCheckPro->bind_param("i", $id_docente);
                    $stmtCheckPro->execute();
                    $resPro = $stmtCheckPro->get_result()->fetch_assoc();
                    $stmtCheckPro->close();

                    if ($resPro) {
                        $stmtUpdPro = $conn->prepare("UPDATE appSIP_prodep SET fecha_iniciopro = ?, fecha_terminopro = ?, prodep = 1 WHERE investigadorp_id = ?");
                        $stmtUpdPro->bind_param("ssi", $fecha_inicio_prodep, $fecha_termino_prodep, $id_docente);
                        $stmtUpdPro->execute();
                        $stmtUpdPro->close();
                    } else {
                        $stmtInsPro = $conn->prepare("INSERT INTO appSIP_prodep (prodep, fecha_iniciopro, fecha_terminopro, investigadorp_id) VALUES (1, ?, ?, ?)");
                        $stmtInsPro->bind_param("ssi", $fecha_inicio_prodep, $fecha_termino_prodep, $id_docente);
                        $stmtInsPro->execute();
                        $stmtInsPro->close();
                    }
                } else {
                    $stmtDelPro = $conn->prepare("DELETE FROM appSIP_prodep WHERE investigadorp_id = ?");
                    $stmtDelPro->bind_param("i", $id_docente);
                    $stmtDelPro->execute();
                    $stmtDelPro->close();
                }

                $actualizados++;

            } else {
                // =============================================================
                // CASO 2: EL DOCENTE NO EXISTE -> INSERCIÓN NUEVA (INSERT)
                // =============================================================
                
                // Las fechas de esta tabla son DATE (fecha_nacimiento, fecha_ingreso, registrado)
                $sqlInsDocente = "INSERT INTO appSIP_docente (
                    nombre, apellido_paterno, apellido_materno, fecha_nacimiento, rfc, no_empleado,
                    genero, area_Academica, estado, grado, puesto, fecha_ingreso, registrado, user_id,
                    docencia, cuerpo_academico, linea_investigacion, grupo_investigacion
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"; 
                
                $docencia_inicial = 0; 
                $stmtIns = $conn->prepare($sqlInsDocente);
                $stmtIns->bind_param("ssssssssissssiisss",
                    $nombre, $apellido_paterno, $apellido_materno, $fecha_nacimiento, $rfc, $no_empleado,
                    $genero, $area_academica, $estado, $grado, $puesto, $fecha_ingreso, $fecha_actual, $user_id,
                    $docencia_inicial, $cuerpo_academico, $linea_investigacion, $grupo_investigacion
                );
                $stmtIns->execute();
                $id_nuevo_docente = $conn->insert_id;
                $stmtIns->close();

                // INSERCIÓN EN MONITOREO: Las 3 columnas de tiempo son DATETIME ("iisisis")
                $sqlInsMonitoreo = "INSERT INTO appSIP_monitoreo (
                    id_docente, registro_usuario, fecha_registro, 
                    actualizacion_usuarioD, fecha_actualizacionD, 
                    actualizacion_usuarioM, fecha_actualizacionM
                ) VALUES (?, ?, ?, ?, ?, ?, ?)";
                
                $stmtInsMon = $conn->prepare($sqlInsMonitoreo);
                $stmtInsMon->bind_param("iisisis", 
                    $id_nuevo_docente, $user_id, $fecha_hora_actual,
                    $user_id, $fecha_hora_actual,
                    $user_id, $fecha_hora_actual
                );
                $stmtInsMon->execute();
                $stmtInsMon->close();

                // Registro Inicial SNII (DATE)
                if ($tiene_snii) {
                    $stmtInsSnii = $conn->prepare("INSERT INTO appSIP_snii (catonivel, fecha_iniciosnii, fecha_terminosnii, investigadors_id, snii) VALUES (?, ?, ?, ?, 1)");
                    $stmtInsSnii->bind_param("sssi", $catonivel, $fecha_inicio_snii, $fecha_termino_snii, $id_nuevo_docente);
                    $stmtInsSnii->execute();
                    $stmtInsSnii->close();
                }

                // Registro Inicial PRODEP (DATE)
                if ($tiene_prodep) {
                    $stmtInsProdep = $conn->prepare("INSERT INTO appSIP_prodep (prodep, fecha_iniciopro, fecha_terminopro, investigadorp_id) VALUES (1, ?, ?, ?)");
                    $stmtInsProdep->bind_param("ssi", $fecha_inicio_prodep, $fecha_termino_prodep, $id_nuevo_docente);
                    $stmtInsProdep->execute();
                    $stmtInsProdep->close();
                }

                $nuevos++;
            }
        }

        // Confirmar la transacción limpia
        $conn->commit();
        
        $_SESSION['import_success'] = true;
        $_SESSION['import_nuevos'] = $nuevos;
        $_SESSION['import_actualizados'] = $actualizados;

        header("Location: ../estadistica.php"); 
        exit();

    } catch (Exception $e) {
        if (isset($conn) && $conn->ping()) { $conn->rollback(); }
        $_SESSION['import_error'] = $e->getMessage();
        header("Location: ../estadistica.php");
        exit();
    }
}
?>