// registrar.js

function toggleFields(id, show) {
    const section = document.getElementById(id);
    section.style.display = show ? 'flex' : 'none';

    // Buscamos todos los inputs y selects dentro de esa sección (prodep o snii)
    const inputs = section.querySelectorAll('input, select');

    inputs.forEach(input => {
        if (show) {
            input.setAttribute('required', 'required'); // Agregamos el atributo required
        } else {
            input.removeAttribute('required'); // Lo quitamos si se apaga el switch
            input.value = ""; 
        }
    });
}

// Validación especial para la tabla de Programas antes de enviar
document.querySelector('form').addEventListener('submit', function(e) {
    const docenciaActiva = document.getElementById('checkClase').checked;
    const tablaCuerpo = document.getElementById('tablaClases').getElementsByTagName('tbody')[0];

    // Si el switch de docencia está prendido pero la tabla no tiene filas
    if (docenciaActiva && tablaCuerpo.rows.length === 0) {
        e.preventDefault(); // EVITA QUE SE VAYA A registrar_docente.php
        Swal.fire({
            icon: 'error',
            title: 'Carga Académica incompleta',
            text: 'Si activó la docencia, debe agregar al menos un programa educativo con el botón "Agregar".',
            confirmButtonColor: '#3085d6'
        });
    }
});

function toggleClase(show) {
    document.getElementById('seccionClases').style.display = show ? 'flex' : 'none';
    // No ponemos required aquí porque el usuario debe usar el botón "Agregar"
}

// Función principal para agregar a la tabla
function agregarFila() {
    const select = document.getElementById('selectPrograma');
    const horasInput = document.getElementById('inputHoras');
    
    if (select.value === "") {
        Swal.fire({
            icon: 'warning',
            title: 'Atención',
            text: 'Por favor, selecciona un programa válido',
            confirmButtonColor: '#3085d6'
        });
        return;
    }

    const horas = horasInput.value;
    if (horas === "" || horas <= 0) { 
        Swal.fire({
            icon: 'warning',
            title: 'Atención',
            text: 'Ingresa un número de horas mayor a 0',
            confirmButtonColor: '#3085d6'
        });
        return;
    }

    const programaTexto = select.options[select.selectedIndex].text;
    const programaValue = select.value;

    const tabla = document.getElementById('tablaClases').getElementsByTagName('tbody')[0];
    const nuevaFila = tabla.insertRow();
    nuevaFila.setAttribute('data-programa', programaValue); 

    nuevaFila.innerHTML = `
        <td>${programaTexto}<input type="hidden" name="programa[]" value="${programaValue}"></td>
        <td><span class="lbl-horas">${horas}</span><input type="hidden" name="horas[]" value="${horas}"></td>
        <td>
            <button type="button" class="btn btn-warning btn-sm" onclick="editarFila(this)">Editar</button>
            <button type="button" class="btn btn-danger btn-sm" onclick="eliminarFila(this)">Eliminar</button>
        </td>
    `;

    // Filtro: Esta línea busca el option por valor y lo oculta sin importar el grupo
    select.querySelector(`option[value="${programaValue}"]`).style.display = 'none';
    
    select.selectedIndex = 0;
    horasInput.value = "";
}

function eliminarFila(btn) {
    const fila = btn.parentElement.parentElement;
    const valor = fila.getAttribute('data-programa');
    
    // Volver a mostrar la opción en el select
    document.getElementById('selectPrograma').querySelector(`option[value="${valor}"]`).style.display = 'block';
    
    fila.remove();
}

// Función para editar horas
function editarFila(btn) {
    const fila = btn.parentElement.parentElement;
    const spanHoras = fila.querySelector('.lbl-horas');
    const inputOculto = fila.querySelector('input[name="horas[]"]');
    
    // En lugar de prompt(), usamos Swal.fire con un input
    Swal.fire({
        title: 'Editar horas',
        input: 'number', // Esto crea el campo de texto para números
        inputLabel: 'Ingrese el nuevo número de horas',
        inputValue: spanHoras.innerText, // El valor que ya tenía
        showCancelButton: true,
        confirmButtonText: 'Guardar',
        cancelButtonText: 'Cancelar',
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33',
        // Validación interna de SweetAlert (evita que acepten valores vacíos o negativos)
        inputValidator: (value) => {
            if (!value || value <= 0) {
                return 'Por favor, ingresa un número de horas válido y mayor a 0';
            }
        }
    }).then((result) => {
        /* .then() se ejecuta cuando el usuario cierra la alerta */
        
        if (result.isConfirmed) {
            // result.value contiene lo que el usuario escribió
            const nuevasHoras = result.value;
            
            // Actualizamos la tabla visualmente y el input oculto
            spanHoras.innerText = nuevasHoras;
            inputOculto.value = nuevasHoras;

            // Opcional: Una confirmación rápida de que se guardó
            const Toast = Swal.mixin({
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 2000,
                timerProgressBar: true
            });
            Toast.fire({
                icon: 'success',
                title: 'Horas actualizadas'
            });
        }
    });
}

function filtrarSelect() {
    const input = document.getElementById('filtroPrograma').value.toLowerCase();
    const select = document.getElementById('selectPrograma');
    const options = select.querySelectorAll('option');

    options.forEach(option => {
        // Obviamos la opción por defecto "Seleccione..."
        if (option.value === "") return;

        const text = option.text.toLowerCase();
        
        // Verificamos si la opción debe estar oculta porque YA fue agregada a la tabla
        // Buscamos si existe alguna fila en la tabla que tenga este valor
        const yaAgregada = document.querySelector(`#tablaClases tbody tr[data-programa="${option.value}"]`) !== null;

        // Lógica de visibilidad:
        // Se muestra si coincide con el texto Y no ha sido agregada previamente
        if (text.includes(input) && !yaAgregada) {
            option.style.display = '';
        } else {
            option.style.display = 'none';
        }
    });
}