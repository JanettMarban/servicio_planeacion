<?php
    session_set_cookie_params(0);
    session_start();

    $_SESSION['ultimo_acceso'] = time();

    // --- NUEVO: Evitar que el navegador guarde los datos en caché ---
    header("Cache-Control: no-cache, no-store, must-revalidate"); 
    header("Pragma: no-cache"); 
    header("Expires: 0");

    // Verificar si el usuario está autenticado
    if (empty($_SESSION["id"])) {
        header("location: login.php");
        exit();
    }

    $rol_u = $_SESSION["tipo"];
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SIE-ICBI | Registrar Docente</title>
    <link rel="icon" href="https://cdn-icons-png.flaticon.com/512/2942/2942813.png" type="image/png">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/registrar.css">
</head>
<body>

    <script>
        let timeout;
        const logoutTime = 5 * 60 * 1000; // 10 minutos

        function resetTimer() {
            clearTimeout(timeout);
            // Dentro de tu resetTimer
            timeout = setTimeout(() => {
                detenerDetectores();

                // 1. Avisamos al servidor INMEDIATAMENTE que cierre la sesión en PHP
                // Usamos fetch para que sea silencioso antes de mostrar el mensaje
                fetch('controlador/cerrar_sesion.php')
                .then(() => {
                    // 2. Una vez que el servidor la destruyó, mostramos el mensaje
                    Swal.fire({
                        title: 'Sesión expirada',
                        text: 'Tu sesión ha sido cerrada por inactividad.',
                        icon: 'warning',
                        confirmButtonText: 'Ir al inicio',
                        allowOutsideClick: false,
                        allowEscapeKey: false
                    }).then(() => {
                        window.location.href = 'login.php'; // O tu página de inicio
                    });
                });

            }, logoutTime);
        }

        function detenerDetectores() {
            document.onmousemove = null;
            document.onkeypress = null;
            document.onscroll = null;
            document.onclick = null;
        }

        window.onload = resetTimer;
        document.onmousemove = resetTimer;
        document.onkeypress = resetTimer;
        document.onscroll = resetTimer;
        document.onclick = resetTimer;

        // Asegurar que el envío del formulario no destruya la sesión en el evento unload
        document.querySelector('form').addEventListener('submit', function() {
            sessionStorage.setItem('navegando', 'true');
        });
    </script>

    <nav class="navbar navbar-expand-lg navbar-dark custom-blue">
        <div class="container-fluid">
            <a class="navbar-brand fw-bold" href="#">SIE-ICBI</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item"><a class="nav-link" href="home.php">Home</a></li>
                    <li class="nav-item"><a class="nav-link active" href="registrar.php">Registrar</a></li>
                    <li class="nav-item"><a class="nav-link" href="consulta.php">Consulta</a></li>
                    <li class="nav-item"><a class="nav-link" href="monitoreo.php" <?php if (strpos($rol_u, 'Academico') === 0 && strlen($rol_u) > 9) echo "hidden"; ?>>Monitoreo</a></li>
                    <li class="nav-item"><a class="nav-link" href="estadistica.php" <?php if (strpos($rol_u, 'Academico') === 0 && strlen($rol_u) > 9) echo "hidden"; ?>>Estadística</a></li>
                    <li class="nav-item"><a class="nav-link" href="911.php" <?php if (strpos($rol_u, 'Academico') === 0 && strlen($rol_u) > 9) echo "hidden"; ?>>911</a></li>
                    <li class="nav-item"><a class="nav-link" href="usuarios.php" <?php if (strpos($rol_u, 'Academico') === 0 && strlen($rol_u) > 9) echo "hidden"; ?>>Usuarios</a></li>
                    <li class="nav-item"><a class="nav-link text-warning" href="controlador/cerrar_sesion.php">Salir</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container my-5">
        <div class="card shadow-sm p-4 border-0">
            <form action="controlador/registrar_docente.php" method="POST">
                
                <h4 class="text-primary"><i class="fas fa-user me-2"></i>Datos Generales</h4><hr>
                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <label>Nombre <span class="text-danger">*</span></label>
                        <input type="text" name="nombre" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label>Apellido paterno <span class="text-danger">*</span></label>
                        <input type="text" name="apellido_paterno" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label>Apellido materno <span class="text-danger">*</span></label>
                        <input type="text" name="apellido_materno" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label>Fecha de Nacimiento <span class="text-danger">*</span></label>
                        <input type="date" name="fecha_nacimiento" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label>RFC <span class="text-danger">*</span></label>
                        <input type="text" name="rfc" class="form-control" maxlength="13" required>
                    </div>
                    <div class="col-md-4">
                        <label>No empleado <span class="text-danger">*</span></label>
                        <input type="number" name="no_empleado" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label>Género <span class="text-danger">*</span></label>
                        <select name="genero" class="form-select" required>
                            <option value="">Seleccione ...</option>
                            <option value="H">Masculino</option>
                            <option value="M">Femenino</option>
                            <option value="O">Otro</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label>Área Académica <span class="text-danger">*</span></label>
                        <select name="area_academica" class="form-select" required>
                            <option value="Ninguna">Ninguna ...</option>
                            <option value="B">Área Académica de Biología</option>
                            <option value="CTyM">Área Académica de Ciencias de la Tierra y Materiales</option>
                            <option value="CyE">Área Académica de Computación y Electrónica</option>
                            <option value="IyA">Área Académica de Ingeniería y Arquitectura</option>
                            <option value="MyF">Área Académica de Matemáticas y Física</option>
                            <option value="Q">Área Académica de Química</option>
                            <option value="DES">Instituto de Ciencias Básicas e Ingeniería</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                    <label>Cuerpo Académico</label>
                                    <select name="cuerpo_academico" id="edit_cuerpo_academico" class="form-select">
                                    <option value="Ninguna">Ninguna ...</option>
                                    <option value="Arquitectura, tecnología y habitabilidad">Arquitectura, tecnología y habitabilidad</option>
                                    <option value="Biotecnología y microbiología ambientales">Biotecnología y microbiología ambientales</option>
                                    <option value="Ciencia de datos para toma de decisiones">Ciencia de datos para toma de decisiones</option>
                                    <option value="Ciencias ambientales">Ciencias ambientales</option>
                                    <option value="Ciencias de la tierra">Ciencias de la tierra</option>
                                    <option value="Computación inteligente">Computación inteligente</option>
                                    <option value="Configuraciones espaciales en el habitar">Configuraciones espaciales en el habitar</option>
                                    <option value="Conservación biológica">Conservación biológica</option>
                                    <option value="Didáctica de la matemática">Didáctica de la matemática</option>
                                    <option value="Ecología">Ecología</option>
                                    <option value="Electrónica y control">Electrónica y control</option>
                                    <option value="Física - matemática aplicada a la ingeniería">Física - matemática aplicada a la ingeniería</option>
                                    <option value="Gravitación y física matemática">Gravitación y física matemática</option>
                                    <option value="Historia natural">Historia natural</option>
                                    <option value="Ingeniería civil forense">Ingeniería civil forense</option>
                                    <option value="Ingeniería civil sustentable y tecnología de materiales">Ingeniería civil sustentable y tecnología de materiales</option>
                                    <option value="Ingeniería de sistemas organizacionales">Ingeniería de sistemas organizacionales</option>
                                    <option value="Matemáticas aplicadas a biología y ciencias de la computación">Matemáticas aplicadas a biología y ciencias de la computación</option>
                                    <option value="Materiales avanzados">Materiales avanzados</option>
                                    <option value="Materiales poliméricos y nanoestructurados">Materiales poliméricos y nanoestructurados</option>
                                    <option value="Metalúrgia">Metalúrgia</option>
                                    <option value="Procesos químicos y físicos del estado sólido">Procesos químicos y físicos del estado sólido</option>
                                    <option value="Propiedades y funcionalidad de alimentos">Propiedades y funcionalidad de alimentos</option>
                                    <option value="Química analítica y química física de soluciones y superficies">Química analítica y química física de soluciones y superficies</option>
                                    <option value="Química aplicada a sistemas teórico-experimental">Química aplicada a sistemas teórico-experimental</option>
                                    <option value="Química básica">Química básica</option>
                                    <option value="Química en alimentos">Química en alimentos</option>
                                    <option value="Química inorgánica experimental y computacional">Química inorgánica experimental y computacional</option>
                                    <option value="Sistemas dinámicos">Sistemas dinámicos</option>
                                    <option value="Sistemas ópticos y electrónicos">Sistemas ópticos y electrónicos</option>
                                    <option value="Sistemática y biogeografía">Sistemática y biogeografía</option>
                                    <option value="Tecnologías avanzadas en ingeniería">Tecnologías avanzadas en ingeniería</option>
                                    <option value="Uso, manejo y conservación de la biodiversidad">Uso, manejo y conservación de la biodiversidad</option>
                                    </select>
                             </div>
                   
                                <div class="col-md-4">
                                    <label>Línea de Investigación</label>
                                    <select name="linea_investigacion" id="edit_linea_investigacion" class="form-select">
                                        <option value="Ninguna">Ninguna ...</option>
                                        <option value="Análisis, diseño y optimización de sistemas sociotécnicos">Análisis, diseño y optimización de sistemas sociotécnicos</option>
                                        <option value="Arquitectura administración y conservación">Arquitectura administración y conservación</option>
                                        <option value="Automatización y optimización de sistemas de manufactura">Automatización y optimización de sistemas de manufactura</option>
                                        <option value="biología y sociedad">biología y sociedad</option>
                                        <option value="Bromatología, funcionalidad y aspectos sensoriales de los alimentos">Bromatología, funcionalidad y aspectos sensoriales de los alimentos</option>
                                        <option value="Conservación de especies y ecosistemas">Conservación de especies y ecosistemas</option>
                                        <option value="Construcción sostenible y tecnología de materiales">Construcción sostenible y tecnología de materiales</option>
                                        <option value="Diseño y caracterización de dispositivos ópticos y electrónicos">Diseño y caracterización de dispositivos ópticos y electrónicos</option>
                                        <option value="Diseño y desarrollo de metodologías de análisis químico teórico-experimental">Diseño y desarrollo de metodologías de análisis químico teórico-experimental</option>
                                        <option value="Ecología aplicada a la conservación biológica">Ecología aplicada a la conservación biológica</option>
                                        <option value="Estudio de estructura molecular y electrónica de compuestos químicos">Estudio de estructura molecular y electrónica de compuestos químicos</option>
                                        <option value="Estudio y desarrollo de métodos analíticos y de separación">Estudio y desarrollo de métodos analíticos y de separación</option>
                                        <option value="Estudios de los productos naturales">Estudios de los productos naturales</option>
                                        <option value="Evaluación y remediación de sistemas acuáticos, terrestres y atmosféricos">Evaluación y remediación de sistemas acuáticos, terrestres y atmosféricos</option>
                                        <option value="Filogenia, taxonomía, patrones espaciales y temporales de la biodiversidad">Filogenia, taxonomía, patrones espaciales y temporales de la biodiversidad</option>
                                        <option value="Física - matemática de procesos clásicos y cuánticos">Física - matemática de procesos clásicos y cuánticos</option>
                                        <option value="Física teórica y computacional de sistemas gravitacionales y nucleares">Física teórica y computacional de sistemas gravitacionales y nucleares</option>
                                        <option value="Geodinámica">Geodinámica</option>
                                        <option value="Geología ambiental">Geología ambiental</option>
                                        <option value="Geoquímica y paleoambiente">Geoquímica y paleoambiente</option>
                                        <option value="Helmintos, bioindicadores, impacto ambiental y salud">Helmintos, bioindicadores, impacto ambiental y salud</option>
                                        <option value="Impacto y evaluación de la contaminación ambiental">Impacto y evaluación de la contaminación ambiental</option>
                                        <option value="Innovación en robótica, automatización y control automático para sistemas dinámicos y procesos industriales">Innovación en robótica, automatización y control automático para sistemas dinámicos y procesos industriales</option>
                                        <option value="Innovación y desarrollo tecnológico">Innovación y desarrollo tecnológico</option>
                                        <option value="Inteligencia computacional para el análisis y simulación de sistemas complejos">Inteligencia computacional para el análisis y simulación de sistemas complejos</option>
                                        <option value="Mitigación de riesgos en ingeniería civil">Mitigación de riesgos en ingeniería civil</option>
                                        <option value="Modelación matemática">Modelación matemática</option>
                                        <option value="Modelos matemáticos y computacionales aplicados a la ingeniería">Modelos matemáticos y computacionales aplicados a la ingeniería</option>
                                        <option value="Morfologías del hábitat en las ciudades">Morfologías del hábitat en las ciudades</option>
                                        <option value="Paleontología y paleobiología">Paleontología y paleobiología</option>
                                        <option value="Plantas y hongos: biodiversidad, fisiología, cultivo y potencial de uso">Plantas y hongos: biodiversidad, fisiología, cultivo y potencial de uso</option>
                                        <option value="Procesamiento de minerales para el desarrollo de materiales avanzados">Procesamiento de minerales para el desarrollo de materiales avanzados</option>
                                        <option value="Procesos de metalurgia extractiva">Procesos de metalurgia extractiva</option>
                                        <option value="Procesos electroquímicos">Procesos electroquímicos</option>
                                        <option value="Química de compuestos inorgánicos covalentes y de coordinación">Química de compuestos inorgánicos covalentes y de coordinación</option>
                                        <option value="Química de elementos transicionales">Química de elementos transicionales</option>
                                        <option value="Química física teórica y experimental de soluciones y superficies">Química física teórica y experimental de soluciones y superficies</option>
                                        <option value="Química organometálica y catálisis">Química organometálica y catálisis</option>
                                        <option value="Resolución de problemas y epistemología de las ideas germinales">Resolución de problemas y epistemología de las ideas germinales</option>
                                        <option value="Seguridad alimentaria">Seguridad alimentaria</option>
                                        <option value="Sistemas dinámicos con aplicaciones en topología, ecuaciones diferenciales, estadística y neurociencias">Sistemas dinámicos con aplicaciones en topología, ecuaciones diferenciales, estadística y neurociencias</option>
                                        <option value="Síntesis de compuestos orgánicos">Síntesis de compuestos orgánicos</option>
                                        <option value="Síntesis, caracterización y aplicación de polímeros y nanomateriales">Síntesis, caracterización y aplicación de polímeros y nanomateriales</option>
                                        <option value="Sólidos particulados">Sólidos particulados</option>
                                        <option value="Tratamiento y tecnologías ambientales">Tratamiento y tecnologías ambientales</option>
                                        <option value="Técnicas inteligentes y analíticas para la toma de decisiones">Técnicas inteligentes y analíticas para la toma de decisiones</option>
                                    </select>
                                </div>
                   <div class="col-md-4">
                        <label>Grupo de Investigación <span class="text-danger">*</span></label>
                        <select name="grupo_investigacion" class="form-select">
                            <option value="Ninguno">Ninguno ...</option>
                            <option value="Análisis Cuántico y Estadístico de Sistemas Físicos">Análisis Cuántico y Estadístico de Sistemas Físicos</option>
                            <option value="Arquitectura y Estudios Urbanos">Arquitectura y Estudios Urbanos</option>
                            <option value="Arquitectura y Tecnología del Hábitat">Arquitectura y Tecnología del Hábitat</option>
                            <option value="Computación para la Innovación en Ambientes Educativos">Computación para la Innovación en Ambientes Educativos</option>
                            <option value="Configuraciones Espaciales en Habitar">Configuraciones Espaciales en Habitar</option>
                            <option value="Estudios Empresariales u Organizacionales Transdiciplinarios y Sistématicos">Estudios Empresariales u Organizacionales Transdiciplinarios y Sistématicos</option>
                            <option value="Ingeniería Civil Forense">Ingeniería Civil Forense</option>
                            <option value="Química Aplicada a Sistemas Teórico-Experimental">Química Aplicada a Sistemas Teórico-Experimental</option>
                            <option value="Tecnología de Gráficos Avanzados para Entornos Educativos">Tecnología de Gráficos Avanzados para Entornos Educativos</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label>Tipo de contratación <span class="text-danger">*</span></label>
                        <select name="tipo_contratacion" class="form-select" required>
                            <option value="">Seleccione ...</option>
                            <option value="Investigador por México">Investigador(a) por México</option>
                            <option value="Postdoctorado">Postdoctorado</option>
                            <option value="PMT">PMT</option>
                            <option value="PTC">PTC</option>
                            <option value="PXA">PXA</option>
                            <option value="TDAATC">TDAATC</option>
                            <option value="TDABTC">TDABTC</option>
                            <option value="TDACTC">TDACTC</option>
                            <option value="TDAMT">TDAMT</option>
                            <option value="TDTATC">TDTATC</option>
                            <option value="TDTBTC">TDTBTC</option>
                            <option value="TDTCTC">TDTCTC</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label>Fecha ingreso <span class="text-danger">*</span></label>
                        <input type="date" name="fecha_ingreso" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label>Estado <span class="text-danger">*</span></label>
                        <select name="estado" class="form-select">
                            <option value="Activo">Activo</option>
                            <option value="Inactivo">Inactivo</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label>Grado <span class="text-danger">*</span></label>
                        <select name="grado" class="form-select" required>
                            <option value="">Seleccione ...</option>
                            <option value="Licenciatura">Licenciatura</option>
                            <option value="Maestría">Maestría</option>
                            <option value="Doctorado">Doctorado</option>
                            <option value="Especialidad">Especialidad</option>
                        </select>
                    </div>
                </div>

                <div class="row g-4 mt-2">
                    <div class="col-md-6">
                        <h4 class="text-primary"><i class="fas fa-chalkboard-teacher me-2"></i>Datos PRODEP</h4>
                        <hr>
                        <div class="form-check mb-4">
                            <input class="form-check-input" type="checkbox" name="prodep_act" id="checkProdep" onchange="toggleFields('prodepFields', this.checked)">
                            <label class="form-check-label fw-bold" for="checkProdep">Activar PRODEP</label>
                        </div>
                        
                        <div id="prodepFields" style="display:none;">
                            <div class="mb-4">
                                <label class="form-label">Fecha de Inicio de Vigencia</label>
                                <input type="date" name="f_ini_pro" class="form-control">
                            </div>
                            <div class="mb-4">
                                <label class="form-label">Fecha de Término de Vigencia</label>
                                <input type="date" name="f_ter_pro" class="form-control">
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <h4 class="text-primary"><i class="fas fa-microscope me-2"></i>Datos del SNII</h4>
                        <hr>
                        <div class="form-check mb-4">
                            <input class="form-check-input" type="checkbox" name="snii_act" id="checkSnii" onchange="toggleFields('sniiFields', this.checked)">
                            <label class="form-check-label fw-bold" for="checkSnii">Activar SNII</label>
                        </div>
                        
                        <div id="sniiFields" style="display:none;">
                            <div class="mb-4">
                                <label class="form-label">Categoría o Nivel</label>
                                <select name="snii_categoria" class="form-select">
                                    <option value="1">I</option>
                                    <option value="2">II</option>
                                    <option value="3">III</option>
                                    <option value="EMERITO">EMÉRITO</option>
                                    <option value="C">C</option>
                                </select>
                            </div>
                            <div class="mb-4">
                                <label class="form-label">Fecha de Inicio de Vigencia</label>
                                <input type="date" name="f_ini_snii" class="form-control">
                            </div>
                            <div class="mb-4">
                                <label class="form-label">Fecha de Término de Vigencia</label>
                                <input type="date" name="f_ter_snii" class="form-control">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card my-4 p-3 border-light shadow-sm">
                    <h4 class="text-primary"><i class="fas fa-book-reader me-2"></i>Carga Académica</h4>
                    <hr>
                    <div class="row mb-3">
                        <div class="col-md-3">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="docencia_act" id="checkClase" onchange="toggleClase(this.checked)">
                                <label class="form-check-label" for="checkClase">¿El docente imparte clase?</label>
                            </div>
                        </div>
                    </div>

                    <div id="seccionClases" class="row g-3 align-items-end" style="display:none;">
                        <div class="col-md-5">
                            <label class="form-label">Buscar Programa Educativo</label>
                            <input type="text" id="filtroPrograma" class="form-control mb-2" placeholder="Filtrar..." onkeyup="filtrarSelect()">
                            
                            <label class="form-label">Programa Educativo</label>
                            <select id="selectPrograma" class="form-select">
                                <option value="">Seleccione...</option>
                                <optgroup label="Licenciatura">
                                    <option value="Licenciatura en Arquitectura">Licenciatura en Arquitectura</option>
                                    <option value="Ingeniería Industrial">Ingeniería Industrial</option>
                                    <option value="Licenciatura en Ingeniería Civil">Licenciatura en Ingeniería Civil</option>
                                    <option value="Licenciatura en Ciencias Computacionales">Licenciatura en Ciencias Computacionales</option>
                                    <option value="Licenciatura en Biología">Licenciatura en Biología</option>
                                    <option value="Licenciatura en Minero Metalúrgica">Licenciatura en Minero Metalúrgica</option>
                                    <option value="Licenciatura en Geología Ambiental">Licenciatura en Geología Ambiental</option>
                                    <option value="Licenciatura en Ingeniería en Telecomunicaciones">Licenciatura en Ingeniería en Telecomunicaciones</option>
                                    <option value="Licenciatura en Química">Licenciatura en Química</option>
                                    <option value="Licenciatura en Química de Alimentos">Licenciatura en Química de Alimentos</option>
                                    <option value="Ingeniería de Materiales">Ingeniería de Materiales</option>
                                    <option value="Licenciatura en Física y tecnología Avanzada">Licenciatura en Física y tecnología Avanzada</option>
                                    <option value="Licenciatura en Ingeniería Electrónica">Licenciatura en Ingeniería Electrónica</option>
                                    <option value="Licenciatura en Matemáticas Aplicadas">Licenciatura en Matemáticas Aplicadas</option>
                                    <option value="Ingeniería en Control Automático y Robótica">Ingeniería en Control Automático y Robótica</option>
                                </optgroup>
                                <optgroup label="Maestría">
                                    <option value="Maestría en Tecnologías de la Información para la Educación">Maestría en Tecnologías de la Información para la Educación</option>
                                    <option value="Maestría en Matemáticas">Maestría en Matemáticas</option>
                                    <option value="Maestría en Física y Tecnología Avanzada">Maestría en Física y Tecnología Avanzada</option>
                                    <option value="Maestría en Ciencias en Computación Avanzada y Electrónica">Maestría en Ciencias en Computación Avanzada y Electrónica</option>
                                    <option value="Maestría en Ciencias en Automatización y Control">Maestría en Ciencias en Automatización y Control</option>
                                    <option value="Maestría en Ciencias en Ingeniería Industrial">Maestría en Ciencias en Ingeniería Industrial</option>
                                    <option value="Maestría en Internet de las Cosas">Maestría en Internet de las Cosas</option>
                                    <option value="Maestría en Ciencias de los Materiales">Maestría en Ciencias de los Materiales</option>
                                    <option value="Maestría en Ciencias en Biodiversidad y Conservación">Maestría en Ciencias en Biodiversidad y Conservación</option>
                                    <option value="Maestría en Gestión Ambiental">Maestría en Gestión Ambiental</option>
                                    <option value="Maestría en Ciencias en Matemáticas y su Didáctica">Maestría en Ciencias en Matemáticas y su Didáctica</option>
                                    <option value="Maestría en Química">Maestría en Química</option>
                                </optgroup>
                                <optgroup label="Doctorado">
                                    <option value="Doctorado en Ciencias en Automatización y Control">Doctorado en Ciencias en Automatización y Control</option>
                                    <option value="Doctorado en Ciencias de Ingeniería Industrial">Doctorado en Ciencias de Ingeniería Industrial</option>
                                    <option value="Doctorado en Ciencias Computacionales">Doctorado en Ciencias Computacionales</option>
                                    <option value="Doctorado en Ciencias de Ingeniería con Énfasis en Análisis y Modelación de Sistemas">Doctorado en Ciencias de Ingeniería con Énfasis en Análisis y Modelación de Sistemas</option>
                                    <option value="Doctorado en Ciencias Ambientales">Doctorado en Ciencias Ambientales</option>
                                    <option value="Doctorado (Directo) Química">Doctorado (Directo) Química</option>
                                    <option value="Doctorado (Directo) ciencias Ambientales">Doctorado (Directo) ciencias Ambientales</option>
                                    <option value="Doctorado (Directo) ciencias de los Materiales">Doctorado (Directo) ciencias de los Materiales</option>
                                    <option value="Doctorado en Ciencias en Biodiversidad y Conservación">Doctorado en Ciencias en Biodiversidad y Conservación</option>
                                    <option value="Doctorado (Tradicional) en Ciencias de los Materiales">Doctorado (Tradicional) en Ciencias de los Materiales</option>
                                    <option value="Doctorado en Química (Tradicional)">Doctorado en Química (Tradicional)</option>
                                </optgroup>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Horas</label>
                            <input type="number" id="inputHoras" class="form-control" placeholder="Ej. 20">
                        </div>
                        <div class="col-md-2">
                            <button type="button" class="btn btn-success w-100" onclick="agregarFila()">Agregar</button>
                        </div>
                    </div>

                    <div class="table-responsive mt-3">
                        <table class="table table-bordered" id="tablaClases">
                            <thead class="table-light">
                                <tr>
                                    <th>Programa Educativo</th>
                                    <th>Horas</th>
                                    <th>Acción</th>
                                </tr>
                            </thead>
                            <tbody>
                                </tbody>
                        </table>
                    </div>
                </div>

                <div class="text-end">
                    <button type="submit" class="btn btn-primary px-5">Guardar Registro</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // ---- 1. Detectar navegación interna (clic en enlaces del mismo sitio) ----
        document.addEventListener('click', function(e) {
            let enlace = e.target.closest('a');
            if (enlace && enlace.href) {
                let url = new URL(enlace.href);
                // Si es del mismo dominio y no abre en nueva pestaña
                if (url.origin === window.location.origin && enlace.target !== '_blank') {
                    sessionStorage.setItem('navegando', 'true');
                }
            }
        });

        // ---- 2. Al cargar la página, limpiar la bandera ----
        sessionStorage.removeItem('navegando');

        // ---- 3. Cierre de sesión al cerrar la pestaña (pero no si es navegación interna) ----
        window.addEventListener('unload', function() {
            if (sessionStorage.getItem('navegando') === 'true') {
                sessionStorage.removeItem('navegando');
                return; // No cerramos sesión porque estamos navegando dentro del sitio
            }
            // Si no hay bandera, es un cierre real de pestaña/navegador
            fetch('controlador/cerrar_sesion.php?auto=true', {
                method: 'GET',
                keepalive: true
            }).catch(e => console.log("Error al cerrar sesión:", e));
        });

        // ---- 4. Heartbeat opcional ----
        setInterval(function() {
            if (document.visibilityState === 'visible') {
                fetch('controlador/mantener_viva.php').catch(e => console.log);
            }
        }, 20000);

        // ---- 5. Año dinámico ----
        document.getElementById('footer-year').textContent = new Date().getFullYear();
        document.getElementById('year-span').textContent = new Date().getFullYear();
    </script>

    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="js/registrar.js"></script>
    <script src="js/registrar.js"></script>

</body>
</html>