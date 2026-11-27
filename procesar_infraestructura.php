<?php
session_set_cookie_params(0);
session_start();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function responder(bool $ok, string $msg, int $code = 200): void {
    http_response_code($code);
    echo json_encode(['ok' => $ok, 'mensaje' => $msg], JSON_UNESCAPED_UNICODE);
    exit();
}

if (empty($_SESSION['id'])) {
    responder(false, 'Sesión no válida. Vuelve a iniciar sesión.', 401);
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responder(false, 'Método no permitido.', 405);
}

// Mismo criterio de permisos que el menú de 911.php
$rol_u = $_SESSION['tipo'] ?? '';
if (strpos($rol_u, 'Academico') === 0 && strlen($rol_u) > 9) {
    responder(false, 'No tienes permiso para modificar esta información.', 403);
}

require_once 'conexion/conexion.php';
require_once 'infraestructura_campos.php';

$campos  = infraCamposPlanos();
$errores = [];
$datos   = [];

/* ---------- campos simples y celdas de tablas ---------- */
foreach ($campos as $k => $c) {
    if (!isset($_POST[$k])) { continue; }
    $v = trim((string)$_POST[$k]);

    switch ($c['t']) {
        case 'number':
            if ($v === '') { $v = '0'; }
            if (!ctype_digit($v)) { $errores[] = $c['l'] . ': debe ser un número entero positivo.'; break; }
            if (isset($c['max']) && (int)$v > $c['max']) { $errores[] = $c['l'] . ': no puede ser mayor a ' . $c['max'] . '.'; }
            break;
        case 'checkbox':
            $v = ($v === '1') ? '1' : '0';
            break;
        case 'select':
            if (!array_key_exists($v, $c['o'])) { $errores[] = $c['l'] . ': opción no válida.'; }
            break;
        case 'date':
            $d = DateTime::createFromFormat('Y-m-d', $v);
            if ($v !== '' && (!$d || $d->format('Y-m-d') !== $v)) { $errores[] = $c['l'] . ': fecha no válida.'; }
            break;
        default: // text
            if (mb_strlen($v) > 500) { $errores[] = $c['l'] . ': texto demasiado largo.'; }
    }
    $datos[$k] = $v;
}

/* ---------- edificios (preguntas 12 a 16) ---------- */
if (isset($_POST['edificios_enviado'])) {
    $cat   = infraCat();
    $raw   = $_POST['edificios'] ?? [];
    $lista = [];

    if (!is_array($raw) || count($raw) > 50) {
        $errores[] = 'Edificios: datos no válidos (máximo 50).';
    } else {
        $n = 0;
        foreach ($raw as $e) {
            $n++;
            if (!is_array($e)) { continue; }

            $nombre = trim((string)($e['nombre'] ?? ''));
            if ($nombre === '') { $errores[] = "Edificio #$n: falta el nombre o clave."; continue; }
            if (mb_strlen($nombre) > 120) { $errores[] = "Edificio #$n: el nombre es demasiado largo."; continue; }

            $niv = trim((string)($e['niveles'] ?? '0'));
            if ($niv === '') { $niv = '0'; }
            if (!ctype_digit($niv) || (int)$niv > 99) { $errores[] = "Edificio \"$nombre\": niveles no válidos."; continue; }

            $filtrar = function (string $k) use ($e, $cat): array {
                $sel = array_map('strval', (array)($e[$k] ?? []));
                return array_values(array_intersect(array_map('strval', array_keys($cat[$k])), $sel));
            };
            $txt = fn(string $k, int $max) => mb_substr(trim((string)($e[$k] ?? '')), 0, $max);

            $lista[] = [
                'nombre'       => $nombre,
                'niveles'      => (int)$niv,
                'espacios'     => $txt('espacios', 300),
                'paredes'      => $filtrar('paredes'),
                'paredes_otro' => $txt('paredes_otro', 120),
                'techos'       => $filtrar('techos'),
                'techos_otro'  => $txt('techos_otro', 120),
                'pisos'        => $filtrar('pisos'),
                'pisos_otro'   => $txt('pisos_otro', 120),
                'problemas'    => $filtrar('problemas'),
            ];
        }
    }
    if (!$errores) {
        $datos['edificios'] = json_encode($lista, JSON_UNESCAPED_UNICODE);
    }
}

if ($errores) {
    responder(false, implode("\n", $errores), 422);
}

/* ---------- guardar ---------- */
$stmt = $conn->prepare(
    "INSERT INTO appSIP_infraestructura (clave, valor, actualizado_por) VALUES (?, ?, ?)
     ON DUPLICATE KEY UPDATE valor = VALUES(valor), actualizado_por = VALUES(actualizado_por)"
);
if (!$stmt) {
    responder(false, 'Error al preparar la consulta (¿existe la tabla appSIP_infraestructura?).', 500);
}

$uid = (int)$_SESSION['id'];
$conn->begin_transaction();
try {
    foreach ($datos as $k => $v) {
        $stmt->bind_param('ssi', $k, $v, $uid);
        $stmt->execute();
    }
    $conn->commit();
} catch (Throwable $e) {
    $conn->rollback();
    responder(false, 'No se pudo guardar la información.', 500);
}

$stmt->close();
$conn->close();
responder(true, 'Información de infraestructura guardada correctamente.');