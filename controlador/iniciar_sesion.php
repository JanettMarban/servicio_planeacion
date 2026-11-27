<?php 
// 1. PRIMERO configurar la cookie
session_set_cookie_params([
    'lifetime' => 0,      // Obliga a que sea de sesión (RAM)
    'path' => '/',
    'secure' => false,    // Cambia a true si usas HTTPS
    'httponly' => true,   // Evita que JS robe la cookie
    'samesite' => 'Lax'
]);

// 2. DESPUÉS iniciar la sesión
session_start();
date_default_timezone_set('America/Mexico_City');

// Verificar bloqueo por intentos fallidos
if (isset($_SESSION['bloqueo_hasta']) && time() < $_SESSION['bloqueo_hasta']) {
    $tiempo_restante = $_SESSION['bloqueo_hasta'] - time();

    echo "
    <script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>
    <script>
        let tiempo = $tiempo_restante;
        Swal.fire({
            title: 'Demasiados intentos',
            html: 'Espera <b><span id=\"contador\">' + tiempo + '</span></b> segundos para reintentar.',
            icon: 'warning',
            allowOutsideClick: false,
            allowEscapeKey: false,
            showConfirmButton: false,
            didOpen: () => {
                const content = Swal.getHtmlContainer().querySelector('#contador');
                const timer = setInterval(() => {
                    tiempo--;
                    content.textContent = tiempo;

                    if (tiempo <= 0) {
                        clearInterval(timer);
                        window.onbeforeunload = null;
                        location.reload();
                    }
                }, 1000);
            }
        });

        window.onbeforeunload = () => 'Espera a que termine el bloqueo.';
    </script>";
    exit();
}

// Procesar login
if (!empty($_POST["btningresar"])) {

    if (!empty($_POST["usuario"]) && !empty($_POST["password"])) {

        $usuario = trim($_POST["usuario"]);
        $password = $_POST["password"];

        // Buscar usuario
        $sql = $conn->prepare("SELECT * FROM auth_user WHERE username = ?");

        if (!$sql) {
            die("Error en consulta: " . $conn->error);
        }

        $sql->bind_param("s", $usuario);
        $sql->execute();
        $resultado = $sql->get_result();

        $login_correcto = false;
        $datos = null;

        // Verificar usuario y contraseña
        if ($datos = $resultado->fetch_object()) {
            if (password_verify($password, $datos->password)) {
                $login_correcto = true;
            }
        }

        // Login correcto
        if ($login_correcto) {

            unset($_SESSION['intentos']);
            unset($_SESSION['bloqueo_hasta']);

            $_SESSION["id"] = $datos->id;
            $_SESSION["usuario"] = $datos->username;
            $_SESSION["email"] = $datos->email;
            $_SESSION["tipo"] = $datos->username;

            header("location: home.php");
            exit();

        } else {

            // Incrementar intentos
            if (!isset($_SESSION['intentos'])) {
                $_SESSION['intentos'] = 1;
            } else {
                $_SESSION['intentos']++;
            }

            // Bloquear al llegar a 3 intentos
            if ($_SESSION['intentos'] >= 3) {

                $_SESSION['bloqueo_hasta'] = time() + 10; // 10 segundos
                $_SESSION['intentos'] = 0;

                header("location: login.php");
                exit();

            } else {

                $intentos_restantes = 3 - $_SESSION['intentos'];

                echo "
                <div class='alert alert-danger'>
                    Acceso denegado: usuario o contraseña incorrectos. 
                    Intentos restantes: <b>$intentos_restantes</b>
                </div>";
            }
        }

    } else {

        echo "
        <div class='alert alert-danger'>
            Acceso denegado: ingrese usuario y contraseña.
        </div>";
    }

    // Limpiar POST para evitar reenvío
    echo '
    <script>
        if (window.history.replaceState) {
            window.history.replaceState(null, null, window.location.pathname);
        }
    </script>';
}
?>