<?php
session_set_cookie_params(0);
session_start();

// Renueva la marca de actividad de la sesión
if (!empty($_SESSION['id'])) {
    $_SESSION['ultimo_acceso'] = time();
}

// Sin contenido: la página no necesita respuesta
http_response_code(204);