<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="css/login.css">
    <title>Ink & Think: Acceso</title>
    <link rel="icon" href="https://cdn-icons-png.flaticon.com/512/2942/2942813.png" type="image/png">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/boxicons@latest/css/boxicons.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>
    <?php require "conexion/conexion.php"; ?>

    <div class="container" id="container">
        <div class="forms-container">
            <div class="signin-signup">               
                <form enctype="multipart/form-data" method="POST" class="sign-in-form">
                    <h2 class="title">Iniciar sesión</h2>
                    
                    <?php require "controlador/iniciar_sesion.php"; ?>

                    <div class="input-field">
                        <i class="bx bx-user"></i>
                        <input type="text" placeholder="Nombre de usuario" name="usuario" required>
                    </div>
                    
                    <div class="input-field">
                        <i class="bx bx-lock"></i>
                        <input type="password" placeholder="Contraseña" name="password" id="verContrasenaLogin" required>
                    </div>
                    
                    <div class="checkbox-container">
                        <label>
                            Ver contraseña
                            <input type="checkbox" onclick="showPwd('verContrasenaLogin')">
                        </label>
                    </div>

                    <input type="submit" value="Iniciar sesión" class="btn solid" name="btningresar">
                </form>
            </div>
        </div>

        <div class="panels-container">
            <div class="panel left-panel">
                <div class="content">
                    <h3>¡Hola!</h3>
                    <p>Bienvenido al Sistema de Información Ejecutiva del ICBI.</p>
                </div>
                <div id="carouselLogin" class="carousel slide carousel-fade login-carousel" data-bs-ride="carousel">
                    <div class="carousel-inner rounded shadow-lg">
                        <div class="carousel-item active" data-bs-interval="4000">
                            <img src="img/image.png" class="d-block w-100" alt="Instalaciones 1">
                        </div>
                        <div class="carousel-item" data-bs-interval="4000">
                            <img src="img/image2.png" class="d-block w-100" alt="Instalaciones 2">
                        </div>
                        <div class="carousel-item" data-bs-interval="4000">
                            <img src="img/image3.png" class="d-block w-100" alt="Instalaciones 3">
                        </div>
                    </div>

                    <!-- Flechas de navegación (prev / next) -->
                    <button class="carousel-control-prev" type="button" data-bs-target="#carouselLogin" data-bs-slide="prev">
                        <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                        <span class="visually-hidden">Anterior</span>
                    </button>
                    <button class="carousel-control-next" type="button" data-bs-target="#carouselLogin" data-bs-slide="next">
                        <span class="carousel-control-next-icon" aria-hidden="true"></span>
                        <span class="visually-hidden">Siguiente</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        function showPwd(inputId) {
            let input = document.getElementById(inputId);
            input.type = (input.type === "password") ? "text" : "password";
        }
    </script>
</body>
</html>