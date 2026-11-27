// Obtener elementos del DOM
const container = document.getElementById('container');
const signUpButton = document.getElementById('sign-up-btn');
const signInButton = document.getElementById('sign-in-btn');
const signUpLink = document.getElementById('sign-up-btn-link');
const signInLink = document.getElementById('sign-in-btn-link');

// 1. Funcionalidad de cambio de panel (animación)
// Al hacer clic en los botones de los paneles laterales
signUpButton.addEventListener('click', () => {
    container.classList.add('sign-up-mode');
});

signInButton.addEventListener('click', () => {
    container.classList.remove('sign-up-mode');
});

// Al hacer clic en los enlaces dentro de los formularios
signUpLink.addEventListener('click', (e) => {
    e.preventDefault(); // Previene el comportamiento por defecto del enlace (#)
    container.classList.add('sign-up-mode');
});

signInLink.addEventListener('click', (e) => {
    e.preventDefault(); // Previene el comportamiento por defecto del enlace (#)
    container.classList.remove('sign-up-mode');
});

// 2. Funcionalidad para mostrar/ocultar contraseña
const showPwd = (inputId) => {
    let input = document.getElementById(inputId);
    if (input.type === "password") {
        input.type = "text";
    } else {
        input.type = "password";
    }
}

// 3. Asegurar que el estado inicial sea correcto
document.addEventListener('DOMContentLoaded', function() {
    // Forzar el modo de inicio de sesión al cargar la página
    container.classList.remove('sign-up-mode');
});