<?php
/*
 * ANEXO DE INFRAESTRUCTURA 911.9I (ciclo 2026-2027)
 * Todas las preguntas del formato oficial están definidas aquí.
 *
 * Tipos de elemento:
 *   q        = texto de la pregunta (encabezado)
 *   text / number / date / select / checkbox
 *   tabla    = cuadrícula de números (p = prefijo, cols, filas, d = valores por defecto)
 *   edificios= bloque dinámico de edificios (preguntas 12 a 16)
 */

function h($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

/* ---------- ayudantes cortos para definir campos ---------- */
function iq(string $l): array { return ['t' => 'q', 'l' => $l]; }
function ic(string $k, string $l, int $d = 0, int $c = 4): array { return ['k' => $k, 't' => 'checkbox', 'l' => $l, 'c' => $c, 'd' => $d]; }
function isn(string $k, string $l, string $d = 'No', int $c = 3): array {
    return ['k' => $k, 't' => 'select', 'l' => $l, 'c' => $c, 'd' => $d, 'o' => ['Si' => 'Sí', 'No' => 'No']];
}
function inum(string $k, string $l, int $d = 0, int $c = 3, array $x = []): array { return array_merge(['k' => $k, 't' => 'number', 'l' => $l, 'c' => $c, 'd' => $d], $x); }
function itx(string $k, string $l, string $d = '', int $c = 6): array { return ['k' => $k, 't' => 'text', 'l' => $l, 'c' => $c, 'd' => $d]; }
function isel(string $k, string $l, array $o, string $d, int $c = 4): array { return ['k' => $k, 't' => 'select', 'l' => $l, 'c' => $c, 'd' => $d, 'o' => $o]; }
function itab(string $p, array $cols, array $filas, array $d = [], array $x = []): array {
    return array_merge(['t' => 'tabla', 'p' => $p, 'cols' => $cols, 'filas' => $filas, 'd' => $d], $x);
}
/** Varios checkboxes: $items = [clave => etiqueta], $on = claves marcadas por defecto */
function igrupo(array $items, array $on = [], int $c = 4): array {
    $o = [];
    foreach ($items as $k => $l) { $o[] = ic($k, $l, in_array($k, $on, true) ? 1 : 0, $c); }
    return $o;
}
/** Varios Sí/No: $items = [clave => etiqueta], $si = claves con Sí por defecto */
function igrupoSN(array $items, array $si = [], int $c = 3): array {
    $o = [];
    foreach ($items as $k => $l) { $o[] = isn($k, $l, in_array($k, $si, true) ? 'Si' : 'No', $c); }
    return $o;
}

/* ---------- catálogos para la información por edificio ---------- */
function infraCat(): array {
    return [
        'paredes' => [
            'tabique'   => 'Tabique, ladrillo, block, piedra, cantera, cemento o concreto',
            'prefab'    => 'Módulos prefabricados',
            'madera'    => 'Madera',
            'lamina'    => 'Lámina metálica, asbesto o cartón',
            'adobe'     => 'Adobe',
            'precarios' => 'Materiales precarios (embarro o bajareque, carrizo, bambú, palma, lámina de cartón, material de desecho, etc)',
            'otro'      => 'Otro',
        ],
        'techos' => [
            'losa'      => 'Losa de concreto o viguetas con bovedilla',
            'multitecho'=> 'Multitecho',
            'teja'      => 'Teja',
            'terrado'   => 'Terrado con viguería',
            'lamina'    => 'Lámina metálica, asbesto o cartón',
            'precarios' => 'Materiales precarios (madera, tejamanil, palma, paja, lámina de cartón, etc)',
            'otro'      => 'Otro',
        ],
        'pisos' => [
            'loseta'  => 'Loseta o algún recubrimiento',
            'cemento' => 'Cemento o firme',
            'madera'  => 'Madera',
            'tierra'  => 'Tierra o materiales removibles',
            'otro'    => 'Otro',
        ],
        'problemas' => [
            'p01' => 'Desprendimiento de algún material de acabados en techo o columnas',
            'p02' => 'Exposición de varillas en losas o columnas',
            'p03' => 'Desperfectos en cancelería de puertas',
            'p04' => 'Desperfectos en cancelería de ventanas',
            'p05' => 'Filtraciones en techo',
            'p06' => 'Flexiones en techo',
            'p07' => 'Fisuras en columnas',
            'p08' => 'Fisuras en techos o muros',
            'p09' => 'Funciona mal o no funciona la instalación eléctrica',
            'p10' => 'Funciona mal o no funciona la instalación hidráulica-sanitaria',
            'p11' => 'Funciona mal o no funciona la red de voz y datos (telefonía y/o cómputo)',
            'p12' => 'Humedad en muros',
            'p13' => 'Hundimiento o inclinación de pisos',
            'p14' => 'Luminarias en mal estado',
            'p15' => 'Movimiento en muros',
            'p16' => 'El edificio se inunda',
            'p17' => 'Problemas en el aire acondicionado',
            'p18' => 'Pisos fisurados',
            'p19' => 'Vibración excesiva en circulaciones, escaleras o techos',
        ],
    ];
}

/** Los 19 edificios capturados en el PDF (valores iniciales si aún no se ha guardado nada). */
function infraEdificiosSeed(): array {
    $ed = [];
    // $techoOtro: '' = solo losa | '-' = losa + otro sin especificar | texto = losa + otro especificado
    $add = function (string $n, int $niv, string $techoOtro, array $pr) use (&$ed) {
        $ed[] = [
            'nombre' => $n, 'niveles' => $niv, 'espacios' => '',
            'paredes' => ['tabique'], 'paredes_otro' => '',
            'techos' => $techoOtro === '' ? ['losa'] : ['losa', 'otro'],
            'techos_otro' => $techoOtro === '-' ? '' : $techoOtro,
            'pisos' => ['loseta', 'cemento'], 'pisos_otro' => '',
            'problemas' => array_map(fn($x) => sprintf('p%02d', $x), $pr),
        ];
    };
    $add('EDIFICIO A - AAIyA', 2, '', [3, 4, 8, 13, 14, 18]);
    $add('EDIFICIO B - AACyE', 2, '', [3, 4, 8, 13, 16, 18]);
    $add('EDIFICIO C - AACTyM', 1, '', [3, 4]);
    $add('EDIFICIO D - AACyE', 2, 'Domo', [3, 4, 5, 14]);
    $add('EDIFICIO E - AAB', 1, '', []);
    $add('EDIFICIO E-01 - AAB', 1, '', [3, 4, 10]);
    $add('EDIFICIO F - AAIyA', 2, 'Domo', [3, 4, 5, 15, 18]);
    $add('EDIFICIO G - AACTyM', 2, 'Tridilosa', [3, 4, 5, 8, 14]);
    $add('EDIFICIO H - AAIyA', 2, '', [3, 4, 9, 13, 14, 18]);
    $add('EDIFICIO I - AAQ', 2, 'Domo', [3, 4, 5, 14, 17]);
    $add('EDIFICIO - AAB', 2, 'Tridilosa', [1, 3, 4, 5, 14, 17]);
    $add('EDIFICIO AACTyM', 1, 'Tridilosa', [2, 3, 4, 5, 9, 10, 12, 14, 17, 18]);
    $add('EDIFICIO CITIS - AACyE', 2, 'Domo, Tridilosa', [1, 3, 4, 5, 7, 8, 12, 13, 14, 17, 18]);
    $add('EDIFICIO - AAIyA', 2, 'Tridilosa', [1, 3, 4, 5, 8, 9, 10, 12, 13, 14, 16]);
    $add('EDIFICIO AAMyF', 3, 'Tridilosa', [14]);
    $add('EDIFICIO MF2 - AAMyF', 1, '', [3, 4, 5, 14]);
    $add('EDIFICIO MF3 - AAMyF', 1, '', [3, 4, 10, 14]);
    $add('EDIFICIO AAQ', 1, '-', [3, 4, 5, 8, 9, 14, 17, 18]);
    $add('EDIFICIO ALIMENTOS - AAQ', 2, '-', [3, 4, 5, 9, 10, 14, 16]);
    return $ed;
}

/* ---------- definición completa del formulario ---------- */
function infraSecciones(): array {
    static $cache = null;
    if ($cache !== null) { return $cache; }

    $esp = [
        'direccion' => 'Dirección', 'serv_escolares' => 'Servicios escolares', 'serv_medico' => 'Servicio médico',
        'biblioteca' => 'Biblioteca(s)', 'canchas' => 'Canchas deportivas', 'areas_verdes' => 'Áreas verdes o jardines',
        'gimnasio' => 'Gimnasio y/o alberca', 'of_violencia' => 'Oficina para atender casos de violencia de género',
        'cafeteria' => 'Cafetería o comedor', 'taller_lab' => 'Taller(es) o laboratorio(s)',
        'albergue' => 'Albergue o internado para alumnos', 'cuidados' => 'Espacios de cuidados (guarderías, lactario, ludoteca)',
        'dormitorios' => 'Dormitorios', 'regaderas' => 'Regaderas', 'cubiculo' => 'Cubículo o sala de maestros',
        'sum' => 'Sala de usos múltiples (auditorio)', 'aulas_art' => 'Aulas de actividades artísticas',
        'aulas_av' => 'Aulas de usos múltiples (audiovisual)', 'cajones' => 'Cajones de estacionamiento', 'cocina' => 'Cocina',
    ];

    // Pregunta 8: solo Sí/No por espacio (cajones sigue siendo cantidad)
    $espSN = [];
    foreach ($esp as $k => $l) {
        if ($k !== 'cajones') { $espSN['esp_' . $k] = $l; }
    }

    $cache = [
        /* ===================== IDENTIFICACIÓN ===================== */
        'identificacion' => ['titulo' => 'Datos de Identificación de la Escuela, Facultad o Unidad Académica', 'campos' => [
            itx('clave_escuela', 'Clave de la escuela, facultad o unidad académica', '13USU2030J', 4),
            itx('nombre_escuela', 'Nombre de la escuela, facultad o unidad académica', 'INSTITUTO DE CIENCIAS BÁSICAS E INGENIERÍA', 8),
            itx('responsable', 'Nombre del responsable del llenado', 'DR. HERIBERTO NICCOLAS MORALES', 8),
            ['k' => 'fecha_llenado', 't' => 'date', 'l' => 'Fecha de llenado', 'c' => 4, 'd' => '2026-09-30'],
        ]],

        /* ===================== I. INMUEBLE (1-11) ===================== */
        'inmueble' => ['titulo' => 'I. Características del Inmueble (preguntas 1 a 11)', 'campos' => array_merge(
            [iq('1. Escriba el número de centros de trabajo que utilizan las instalaciones del inmueble.'),
             inum('centros_trabajo', 'Centros de trabajo', 1, 3, ['min' => 0])],

            [iq('2. Seleccione los niveles o servicios educativos que se imparten en el inmueble (puede señalar más de una opción).')],
            igrupo([
                'niv_inicial' => 'Inicial', 'niv_preescolar' => 'Preescolar', 'niv_primaria' => 'Primaria', 'niv_secundaria' => 'Secundaria',
                'niv_capacitacion' => 'Capacitación para el Trabajo', 'niv_bach_gral' => 'Bachillerato General',
                'niv_bach_tec' => 'Bachillerato Tecnológico o Equivalente', 'niv_tecnico' => 'Técnico Profesional',
                'niv_licenciatura' => 'Licenciatura y Técnico Superior (incluye TSU y Profesional Asociado)', 'niv_posgrado' => 'Posgrado',
            ], ['niv_licenciatura', 'niv_posgrado'], 4),

            [iq('3. Indique si el inmueble se construyó para uso educativo. (Si la respuesta fue Sí, pase a la pregunta 7.)'),
             isn('uso_educativo', 'Construido para uso educativo', 'Si', 3)],

            [iq('4. Indique el fin para el cual fue construido el inmueble (solo si respondió No en la pregunta 3).')],
            igrupo([
                'fin_oficina' => 'Oficina pública o gobierno', 'fin_cultura' => 'Casa de la cultura, centro cultural o museo',
                'fin_casa' => 'Casa habitación o edificios de departamentos', 'fin_investigacion' => 'Centro de investigación, laboratorio u hospital',
                'fin_comercial' => 'Local comercial', 'fin_otros' => 'Otros',
            ], [], 4),
            [itx('fin_otros_esp', 'Especifique (otros)', '', 12)],

            [iq('5. ¿Utiliza temporalmente esta construcción para impartir educación superior? (Si es No, pase a la pregunta 7.)'),
             isn('uso_temporal', 'Uso temporal', 'No', 3)],

            [iq('6. Indique la razón por la que no cuenta con una construcción propia (puede señalar más de una opción).')],
            igrupo([
                'razon_a' => 'a) Están construyendo las instalaciones', 'razon_b' => 'b) Van a comenzar a construir las instalaciones',
                'razon_c' => 'c) En espera de recursos para la construcción de las instalaciones', 'razon_d' => 'd) En espera de ocupar las instalaciones nuevas',
                'razon_e' => 'e) Sin documentación que dé certeza de la situación legal del predio', 'razon_f' => 'f) Reubicación de las instalaciones',
                'razon_g' => 'g) En proceso de demolición/acondicionamiento del terreno', 'razon_h' => 'h) Otra situación',
            ], [], 6),
            [itx('razon_esp', 'Especifique (otra situación)', '', 12)],

            [iq('7. Seleccione la antigüedad del inmueble.'),
             isel('antiguedad', 'Antigüedad del inmueble', [
                 '2 o menos' => 'a) Dos años o menos', '3 a 6' => 'b) De 3 a 6 años', '7 a 12' => 'c) De 7 a 12 años', '13 o mas' => 'd) De 13 años o más',
             ], '13 o mas', 4)],

            // Pregunta 8: solo se indica si existe o no cada espacio (Sí/No).
            // Los cajones de estacionamiento se dejan como cantidad porque la pregunta 44 depende de ese número.
            [iq('8. Indique si existen los siguientes espacios en el inmueble.')],
            igrupoSN($espSN, [], 3),
            [inum('esp_cajones', 'Cajones de estacionamiento (cantidad)', 494, 3, ['min' => 0])],

            [iq('9. Aproximadamente, ¿cuánto mide en metros cuadrados el terreno donde se ubica el inmueble?'),
             isel('medida_terreno', 'Medida del terreno', [
                 'menos de 50' => 'a) Menos de 50 m²', '50 a 499' => 'b) De 50 a 499 m²', '500 a 999' => 'c) De 500 a 999 m²',
                 '1000 a 9999' => 'd) De 1000 a 9999 m²', '10000 o mas' => 'e) De 10,000 m² o más',
             ], '10000 o mas', 4)],

            [iq('10. ¿Cuántos edificios hay en este inmueble?'),
             inum('total_edificios', 'Total de edificios', 19, 3, ['min' => 0])],

            [iq('11. ¿Qué porcentaje de la superficie total del inmueble ocupan los edificios mencionados en la pregunta anterior?'),
             inum('porcentaje_ocupado', '% de superficie ocupada', 25, 3, ['s' => '%', 'max' => 100])]
        )],

        /* ===================== INFORMACIÓN POR EDIFICIO (12-16) ===================== */
        'edificios' => ['titulo' => 'Información por Edificio (preguntas 12 a 16)', 'campos' => [
            iq('Responda estas preguntas tantas veces como edificios tenga la escuela, facultad o unidad académica para uso educativo. Use "Agregar edificio" para añadir uno nuevo.'),
            ['t' => 'edificios'],
        ]],

        /* ===================== SERVICIOS (17-44) ===================== */
        'servicios' => ['titulo' => 'I. Características del Inmueble (preguntas 17 a 44)', 'campos' => array_merge(
            [iq('17. ¿Existe algún tipo de suministro de agua en el inmueble?')],
            igrupoSN(['agua_red' => 'Red pública', 'agua_pozo' => 'Pozo', 'agua_cuerpos' => 'Cuerpos de agua', 'agua_pipas' => 'Pipas', 'agua_otro' => 'Otro'], ['agua_red'], 3),
            [ic('agua_red_regular', 'Si cuentan con red pública: el servicio es regular (mínimo 3 veces por semana)', 0, 6),
             itx('agua_otro_esp', 'Especifique (otro suministro)', '', 6)],

            [iq('18. ¿Existe en el inmueble un medio de almacenamiento de agua?')],
            igrupoSN(['alm_cisterna' => 'Cisterna', 'alm_tinacos' => 'Tinacos', 'alm_tanque' => 'Tanque', 'alm_otro' => 'Otro'], ['alm_cisterna', 'alm_tinacos'], 3),
            [itx('alm_otro_esp', 'Especifique (otro medio)', '', 12)],

            [iq('19. ¿El inmueble cuenta con suministro regular de agua potable (para beber) al menos tres veces por semana?'),
             isn('agua_potable', 'Agua potable para beber', 'No', 3)],

            [iq('20. Seleccione el tipo de suministro de energía eléctrica con el que cuenta el inmueble (considere disponible cuando sea funcional y utilizable durante el horario escolar).')],
            igrupo([
                'luz_contrato' => 'Red pública con contrato', 'luz_sin_contrato' => 'Red pública sin contrato', 'luz_planta' => 'Planta generadora de luz',
                'luz_paneles' => 'Paneles solares con batería (PSB)', 'luz_ninguno' => 'Sin suministro de energía',
            ], ['luz_contrato', 'luz_planta', 'luz_paneles'], 4),

            [iq('21. Cuando falla el suministro eléctrico principal, ¿la escuela cuenta con fuente eléctrica secundaria o de respaldo?'),
             isn('luz_respaldo', 'Fuente de respaldo', 'Si', 3)],

            [iq('22. Durante los últimos 30 días de clases, ¿cuántas veces se interrumpió el suministro eléctrico en el horario escolar?'),
             isel('luz_interrupciones', 'Interrupciones', [
                 'ninguna' => 'Ninguna', '1 a 2' => 'De una a dos', '3 a 5' => 'De tres a cinco', '6 o mas' => 'Seis o más', 'no sabe' => 'No sabe',
             ], 'ninguna', 4)],

            [iq('23. Seleccione el tipo de suministro de gas con el que cuenta el inmueble.')],
            igrupo(['gas_natural' => 'Gas natural', 'gas_estacionario' => 'Gas estacionario', 'gas_cilindros' => 'Cilindros', 'gas_ninguno' => 'No cuenta con instalación de gas'],
                ['gas_estacionario', 'gas_cilindros'], 3),

            [iq('24. Indique el tipo de descarga con el que cuenta el inmueble.')],
            igrupo(['desc_drenaje' => 'Drenaje o colector público', 'desc_fosa' => 'Fosa séptica', 'desc_planta' => 'Planta de tratamiento', 'desc_otro' => 'Otro'],
                ['desc_drenaje'], 3),
            [itx('desc_otro_esp', 'Especifique (otra descarga)', '', 12)],

            [iq('25. ¿Existe separación de aguas negras y pluviales en el inmueble?'), isn('aguas_separadas', 'Separación de aguas', 'No', 3)],

            [iq('26. ¿Existe un programa o procedimiento para la separación, almacenamiento temporal y entrega o recolección de los residuos sólidos urbanos que se generan?'),
             isn('residuos_programa', 'Programa de residuos', 'Si', 3)],

            [iq('27. Indique el nivel de separación de residuos sólidos urbanos aplicado regularmente (no incluye residuos peligrosos, biológico-infecciosos ni de manejo especial).')],
            igrupo(['sep_primaria' => 'Primaria (orgánicos e inorgánicos)', 'sep_secundaria' => 'Secundaria (separa por tipo de material)'], ['sep_primaria', 'sep_secundaria'], 6),

            [iq('28. Escriba el número de cuartos de baño que existen en el inmueble e indique cuántos son para hombres, mujeres y cuántos son mixtos.'),
             itab('q28', ['hombres' => 'Hombres', 'mujeres' => 'Mujeres', 'mixtos' => 'Mixtos'], ['banos' => 'Cuartos de baño'], ['banos' => [30, 30, 10]])],

            [iq('29. Escriba el total de tazas sanitarias, mingitorios y letrinas que existen en el inmueble e indique cuántos están en uso y cuántos fuera de servicio.'),
             itab('q29', ['uso' => 'En uso', 'fuera' => 'Fuera de servicio', 'total' => 'Total'],
                 ['tazas' => 'Tazas sanitarias', 'mingitorios' => 'Mingitorios', 'letrinas' => 'Letrinas'],
                 ['tazas' => [226, 6, 232], 'mingitorios' => [77, 0, 77], 'letrinas' => [0, 0, 0]], ['sumfila' => 'total'])],

            [iq('30. Escriba el número de tazas sanitarias, mingitorios o letrinas que existen en el inmueble e indique cuántos son para hombres, mujeres y mixtos.'),
             itab('q30', ['hombres' => 'Hombres', 'mujeres' => 'Mujeres', 'mixtos' => 'Mixtos'], ['total' => 'Tazas, mingitorios o letrinas'], ['total' => [181, 128, 6]])],

            [iq('31. Del total de tazas, mingitorios y letrinas en uso (pregunta 29), indique cuántos están disponibles para uso de estudiantes, de docentes y administrativos, y para ambos.'),
             itab('q31', ['estudiantes' => 'Uso de estudiantes', 'docentes' => 'Uso de docentes y administrativos', 'ambos' => 'Ambos'],
                 ['tazas' => 'Tazas sanitarias', 'mingitorios' => 'Mingitorios', 'letrinas' => 'Letrinas'],
                 ['tazas' => [230, 14, 244], 'mingitorios' => [81, 1, 82], 'letrinas' => [0, 0, 0]])],

            [iq('32. Escriba el total de lavamanos que existen en el inmueble e indique cuántos están en uso, cuántos fuera de servicio y desglóselos por sexo.'),
             itab('q32', ['uso' => 'En uso', 'fuera' => 'Fuera de servicio', 'total' => 'Total'],
                 ['hombres' => 'Hombres', 'mujeres' => 'Mujeres', 'mixtos' => 'Mixtos'],
                 ['hombres' => [112, 0, 112], 'mujeres' => [18, 0, 18], 'mixtos' => [6, 0, 6]], ['sumfila' => 'total'])],

            [iq('33. Escriba el total de tomas de agua de los bebederos que existen en el inmueble e indique cuántos están en uso y cuántos fuera de servicio.'),
             itab('q33', ['uso' => 'En uso', 'fuera' => 'Fuera de servicio', 'total' => 'Total'], ['tomas' => 'Tomas de agua de bebederos'],
                 ['tomas' => [1, 0, 1]], ['sumfila' => 'total'])],

            [iq('34. ¿La escuela, facultad o unidad académica cuenta con área de mantenimiento?'), isn('mant_area', 'Área de mantenimiento', 'No', 3)],

            [iq('35. ¿Durante el último ciclo escolar, se realizaron obras de rehabilitación o de mantenimiento mayor?'), isn('rehab_obras', 'Obras de rehabilitación', 'Si', 3)],

            [iq('36. Indique qué obras de rehabilitación o mantenimiento mayor se realizaron durante el último ciclo escolar (puede señalar más de una opción).')],
            igrupo([
                'reh_imperm' => 'Impermeabilización', 'reh_albanileria' => 'Albañilería', 'reh_pintura' => 'Pintura general',
                'reh_hidraulica' => 'Restitución de la red hidráulica', 'reh_sanitaria' => 'Restitución de la red sanitaria',
                'reh_estructural' => 'Reforzamiento estructural', 'reh_electrica' => 'Restitución de la red eléctrica',
            ], ['reh_imperm', 'reh_albanileria', 'reh_pintura', 'reh_sanitaria'], 4),

            [iq('37. Durante el último ciclo escolar, ¿se realizaron construcciones nuevas?'), isn('const_nuevas', 'Construcciones nuevas', 'Si', 3)],

            [iq('38. ¿Qué tipo de construcción realizó?')],
            igrupo([
                'con_aulas' => 'Aulas', 'con_deportivos' => 'Espacios deportivos o recreativos', 'con_sanitarios' => 'Sanitarios',
                'con_cubierta' => 'Cubierta / Techumbre / Arcotecho', 'con_barda' => 'Barda / Cerca perimetral', 'con_otro' => 'Otro',
            ], ['con_aulas', 'con_deportivos', 'con_sanitarios', 'con_otro'], 4),
            [itx('con_otro_esp', 'Especifique (otra construcción)', '3a Planta MF', 12)],

            [iq('39. Marque la frecuencia con la que se realiza la limpieza en cuartos de baño en el inmueble.'),
             isel('limpieza_banos', 'Frecuencia de limpieza', [
                 'diario' => 'Diario (una o más veces al día)', '2 a 3 semana' => 'Dos o tres veces a la semana',
                 '1 semana' => 'Una vez a la semana', '15 dias' => 'Una vez cada 15 días o menos',
             ], 'diario', 6)],

            [iq('40. Indique si el inmueble tiene programa de protección civil.'), isn('prot_civil', 'Programa de protección civil', 'Si', 3)],

            [iq('41. Escriba el número de pautas de seguridad para la prevención de riesgos en el inmueble, desglosadas por tipo, e indique cuántas están en buenas condiciones.'),
             itab('q41', ['existentes' => 'Existentes', 'buenas' => 'En buenas condiciones'],
                 ['alarmas' => 'Alarmas', 'botiquin' => 'Botiquín de primeros auxilios', 'extintores' => 'Extintores',
                  'rutas' => 'Señalamientos para rutas de evacuación', 'salidas' => 'Salidas de emergencia', 'zonas' => 'Zonas de seguridad'],
                 ['alarmas' => [11, 5], 'botiquin' => [26, 26], 'extintores' => [256, 256], 'rutas' => [84, 82], 'salidas' => [69, 60], 'zonas' => [8, 4]])],

            [iq('42. Indique si el inmueble cuenta con las siguientes construcciones.')],
            igrupo([
                'cons_barda_comp' => 'Barda o cerca perimetral completa', 'cons_barda_inc' => 'Barda o cerca perimetral incompleta',
                'cons_caseta' => 'Caseta de vigilancia', 'cons_porton' => 'Portón de acceso', 'cons_cubierta' => 'Cubierta / Techumbre / Arcotecho', 'cons_otros' => 'Otros',
            ], ['cons_barda_comp', 'cons_caseta', 'cons_porton'], 4),
            [itx('cons_otros_esp', 'Especifique (otras construcciones)', '', 12)],

            [iq('43. Indique si el inmueble cuenta con internado.'), isn('internado', 'Cuenta con internado', 'No', 3)],

            [iq('44. Del número de cajones de estacionamiento reportados en la pregunta 8, indique cuántos están destinados a:'),
             itab('q44', ['cant' => 'Cajones'],
                 ['estudiantes' => 'Estudiantes', 'docentes' => 'Docentes', 'admin' => 'Administrativos', 'discap' => 'Personas con discapacidad', 'otros' => 'Otros', 'total' => 'Total'],
                 ['estudiantes' => [214], 'docentes' => [257], 'admin' => [4], 'discap' => [19], 'otros' => [0], 'total' => [494]], ['sumcol' => 'total'])]
        )],

        /* ===================== II. DISCAPACIDAD ===================== */
        'discapacidad' => ['titulo' => 'II. Infraestructura para Personas con Discapacidad', 'campos' => array_merge(
            [iq('1. Indique si el inmueble cuenta con infraestructura adecuada para personas con discapacidad (accesos, rampas, señalamientos, lugares de estacionamiento, etc.), equipo, mobiliario o software especializado. (Si la respuesta es No, no conteste las siguientes preguntas.)'),
             isn('disc_infra', 'Infraestructura para discapacidad', 'Si', 3)],

            [iq('2. Indique si las áreas de servicio están acondicionadas para el acceso de las personas con discapacidad.')],
            igrupoSN([
                'disc_aulas' => 'Aulas', 'disc_biblioteca' => 'Biblioteca', 'disc_labs' => 'Laboratorios', 'disc_talleres' => 'Talleres',
                'disc_cafeteria' => 'Cafetería', 'disc_sanitarios' => 'Sanitarios', 'disc_bebederos' => 'Bebederos', 'disc_otros' => 'Otros',
            ], ['disc_aulas', 'disc_biblioteca', 'disc_labs', 'disc_cafeteria', 'disc_sanitarios'], 3),
            [itx('disc_otros_esp', 'Especifique (otras áreas)', '', 12)],

            [iq('3. Escriba el número de cuartos de baño accesibles para personas con discapacidad e indique cuántos son para hombres, mujeres y mixtos, desglosados según su condición.'),
             itab('q_d3', ['hombres' => 'Hombres', 'mujeres' => 'Mujeres', 'mixtos' => 'Mixtos', 'total' => 'Total'],
                 ['uso' => 'En uso', 'fuera' => 'Fuera de servicio'],
                 ['uso' => [16, 16, 0, 32], 'fuera' => [0, 0, 0, 0]], ['sumfila' => 'total'])],

            [iq('4. Escriba el número de señalamientos para personas con discapacidad (Símbolo Internacional de Accesibilidad) que existen en cajones de estacionamiento, aulas, sanitarios, cafetería, elevadores, etc.'),
             inum('disc_senalamientos', 'Señalamientos', 27, 3, ['min' => 0])],

            [iq('5. Seleccione las adecuaciones para personas con discapacidad con las que cuenta el inmueble.')],
            igrupo([
                'adec_rampas' => 'Rampas', 'adec_pavimento' => 'Pavimento táctil', 'adec_barandales' => 'Barandales y pasamanos',
                'adec_baston' => 'Área de detención del bastón', 'adec_elevadores' => 'Elevadores o plataformas', 'adec_tira' => 'Tira antiderrapante en escalera',
            ], ['adec_rampas', 'adec_barandales', 'adec_elevadores', 'adec_tira'], 4),

            [iq('6. ¿La escuela, facultad o unidad académica cuenta con un aula especializada para atender estudiantes con discapacidad?'),
             isn('disc_aula_esp', 'Aula especializada', 'No', 3)],

            [iq('7. Desglose el número de señalamientos para personas con discapacidad que existen en el inmueble.'),
             itab('q_d7', ['cant' => 'Cantidad'],
                 ['croquis' => 'Croquis de localización de áreas de acceso, con simbología braille', 'sordos' => 'Símbolo Mundial de Sordos',
                  'ciegos' => 'Símbolo Mundial de Ciegos', 'perros' => 'Símbolo Mundial de Accesibilidad para Perros Guía',
                  'texto' => 'Símbolo Mundial de Teléfono de Texto para Sordos'])],

            [iq('8. Escriba el número de software especializado para estudiantes con discapacidad que existen en la escuela, facultad o unidad académica.'),
             inum('disc_software', 'Programas', 0, 3, ['min' => 0])],

            [iq('9. Escriba el total de equipo y mobiliario con los que cuenta el inmueble para personas con discapacidad y desglóselos según su estatus.'),
             itab('q_d9', ['operacion' => 'En operación', 'reparacion' => 'En reparación', 'reserva' => 'Guardadas o en reserva', 'total' => 'Total'],
                 ['braille' => 'Impresoras braille', 'pantallas' => 'Pantallas de toque', 'atriles' => 'Atriles', 'telefonos' => 'Teléfonos para personas sordas',
                  'compu_tactil' => 'Computadoras con pantalla táctil', 'teclados' => 'Teclados alternativos', 'lupas' => 'Magnificadores o lupas',
                  'comunicadores' => 'Comunicadores', 'ratones' => 'Ratones (mouse) alternativos', 'otros' => 'Otros'],
                 [], ['sumfila' => 'total']),
             itx('disc_equipo_otros_esp', 'Especifique (otros equipos)', '', 12)]
        )],
    ];
    return $cache;
}

/** Lista plana de campos simples (las tablas se expanden en una celda = un campo numérico). */
function infraCamposPlanos(): array {
    static $out = null;
    if ($out !== null) { return $out; }
    $out = [];
    foreach (infraSecciones() as $sec) {
        foreach ($sec['campos'] as $c) {
            if ($c['t'] === 'q' || $c['t'] === 'edificios') { continue; }
            if ($c['t'] === 'tabla') {
                $ci = array_keys($c['cols']);
                foreach ($c['filas'] as $fk => $fl) {
                    foreach ($ci as $n => $ck) {
                        $k = $c['p'] . '_' . $fk . '_' . $ck;
                        $out[$k] = ['k' => $k, 'l' => $fl . ' / ' . $c['cols'][$ck], 't' => 'number', 'd' => $c['d'][$fk][$n] ?? 0];
                    }
                }
                continue;
            }
            $out[$c['k']] = $c;
        }
    }
    return $out;
}

/** Valores guardados en BD (lo que no exista usa el valor por defecto). */
function cargarInfra($conn): array {
    $vals = [];
    foreach (infraCamposPlanos() as $k => $c) { $vals[$k] = $c['d'] ?? ''; }
    $vals['edificios'] = json_encode(infraEdificiosSeed(), JSON_UNESCAPED_UNICODE);
    $res = $conn->query("SELECT clave, valor FROM appSIP_infraestructura");
    if ($res) {
        while ($r = $res->fetch_assoc()) {
            if (array_key_exists($r['clave'], $vals)) { $vals[$r['clave']] = $r['valor']; }
        }
    }
    return $vals;
}

/* ---------- render ---------- */
function renderCampoInfra(array $c, array $vals): void {
    $t = $c['t'];
    if ($t === 'q') {
        echo '<div class="col-12 mt-3"><h6 class="fw-bold text-primary border-bottom pb-1 mb-0">' . h($c['l']) . '</h6></div>';
        return;
    }
    if ($t === 'tabla') { renderTablaInfra($c, $vals); return; }
    if ($t === 'edificios') { renderEdificiosInfra($vals); return; }

    $k = $c['k']; $v = $vals[$k] ?? ($c['d'] ?? ''); $col = (int)($c['c'] ?? 4);
    echo '<div class="col-md-' . $col . '">';

    if ($t === 'checkbox') {
        echo '<div class="form-check mt-1">';
        echo '<input type="hidden" name="' . h($k) . '" value="0">';
        echo '<input class="form-check-input" type="checkbox" id="f_' . h($k) . '" name="' . h($k) . '" value="1"' . ($v == 1 ? ' checked' : '') . '>';
        echo '<label class="form-check-label" for="f_' . h($k) . '">' . h($c['l']) . '</label></div></div>';
        return;
    }

    echo '<label class="form-label fw-bold small" for="f_' . h($k) . '">' . h($c['l']) . '</label>';
    if ($t === 'select') {
        echo '<select class="form-select" id="f_' . h($k) . '" name="' . h($k) . '">';
        foreach ($c['o'] as $val => $txt) {
            echo '<option value="' . h($val) . '"' . ((string)$v === (string)$val ? ' selected' : '') . '>' . h($txt) . '</option>';
        }
        echo '</select>';
    } else {
        $extra = $t === 'number' ? ' min="0"' . (isset($c['max']) ? ' max="' . (int)$c['max'] . '"' : '') . ' step="1"' : '';
        $input = '<input type="' . h($t) . '" class="form-control" id="f_' . h($k) . '" name="' . h($k) . '" value="' . h($v) . '"' . $extra . '>';
        echo !empty($c['s']) ? '<div class="input-group">' . $input . '<span class="input-group-text">' . h($c['s']) . '</span></div>' : $input;
    }
    echo '</div>';
}

function renderTablaInfra(array $c, array $vals): void {
    $sf = $c['sumfila'] ?? ''; $sc = $c['sumcol'] ?? '';
    echo '<div class="col-12"><div class="table-responsive"><table class="table table-sm table-bordered align-middle infra-tabla" data-sumfila="' . h($sf) . '" data-sumcol="' . h($sc) . '">';
    echo '<thead class="table-light"><tr><th></th>';
    foreach ($c['cols'] as $cl) { echo '<th class="text-center small">' . h($cl) . '</th>'; }
    echo '</tr></thead><tbody>';
    foreach ($c['filas'] as $fk => $fl) {
        echo '<tr data-fila="' . h($fk) . '"><td class="small">' . h($fl) . '</td>';
        foreach (array_keys($c['cols']) as $n => $ck) {
            $k = $c['p'] . '_' . $fk . '_' . $ck;
            $v = $vals[$k] ?? ($c['d'][$fk][$n] ?? 0);
            $calc = ($ck === $sf) || ($fk === $sc);
            echo '<td><input type="number" min="0" step="1" class="form-control form-control-sm text-end' . ($calc ? ' bg-light fw-bold' : '') . '"'
               . ' name="' . h($k) . '" data-col="' . h($ck) . '" value="' . h($v) . '"' . ($calc ? ' readonly' : '') . '></td>';
        }
        echo '</tr>';
    }
    echo '</tbody></table></div></div>';
}

function infraChkGrupo(string $name, array $opts, array $sel): string {
    $sel = array_map('strval', $sel); $o = '';
    foreach ($opts as $k => $l) {
        $o .= '<div class="form-check"><input class="form-check-input" type="checkbox" name="' . h($name) . '[]" value="' . h($k) . '"'
            . (in_array((string)$k, $sel, true) ? ' checked' : '') . '><label class="form-check-label small">' . h($l) . '</label></div>';
    }
    return $o;
}

function renderEdificioInfra($i, array $e, array $cat): void {
    $e += ['nombre' => '', 'niveles' => 1, 'espacios' => '', 'paredes' => [], 'paredes_otro' => '', 'techos' => [], 'techos_otro' => '', 'pisos' => [], 'pisos_otro' => '', 'problemas' => []];
    $n = 'edificios[' . $i . ']';
    echo '<details class="edificio border rounded mb-2 bg-white"><summary class="p-2 fw-bold text-primary"><span class="ed-titulo">' . h($e['nombre'] ?: 'Nuevo edificio') . '</span></summary>';
    echo '<div class="p-3 border-top"><div class="row g-3">';
    echo '<div class="col-md-7"><label class="form-label fw-bold small">12. Nombre o clave del edificio</label><input type="text" class="form-control ed-nombre" maxlength="120" name="' . $n . '[nombre]" value="' . h($e['nombre']) . '"></div>';
    echo '<div class="col-md-2"><label class="form-label fw-bold small">Niveles</label><input type="number" min="0" max="99" class="form-control" name="' . $n . '[niveles]" value="' . h($e['niveles']) . '"></div>';
    echo '<div class="col-md-3 text-end align-self-end"><button type="button" class="btn btn-outline-danger btn-sm btn-quitar-edificio"><i class="fa-solid fa-trash me-1"></i>Quitar edificio</button></div>';
    echo '<div class="col-12"><label class="form-label fw-bold small">Espacios que tiene el edificio</label><input type="text" class="form-control" maxlength="300" name="' . $n . '[espacios]" value="' . h($e['espacios']) . '" placeholder="Ej.: aulas, laboratorios, cubículos"></div>';

    $bloques = [['paredes', '13. Material predominante de paredes o muros'], ['techos', '14. Material predominante de techos'], ['pisos', '15. Material predominante de pisos']];
    foreach ($bloques as [$k, $tit]) {
        echo '<div class="col-md-4"><div class="fw-bold small text-primary mb-1">' . h($tit) . '</div>' . infraChkGrupo($n . '[' . $k . ']', $cat[$k], (array)$e[$k]);
        echo '<input type="text" class="form-control form-control-sm mt-1" maxlength="120" name="' . $n . '[' . $k . '_otro]" value="' . h($e[$k . '_otro']) . '" placeholder="Especifique (si marcó Otro)"></div>';
    }
    echo '<div class="col-12"><div class="fw-bold small text-primary mb-1">16. Problemas que presenta el edificio</div><div style="column-count:2;column-gap:2rem">'
       . infraChkGrupo($n . '[problemas]', $cat['problemas'], (array)$e['problemas']) . '</div></div>';
    echo '</div></div></details>';
}

function renderEdificiosInfra(array $vals): void {
    $cat = infraCat();
    $lista = json_decode($vals['edificios'] ?? '[]', true);
    if (!is_array($lista)) { $lista = []; }
    echo '<div class="col-12"><input type="hidden" name="edificios_enviado" value="1"><div id="listaEdificios">';
    foreach (array_values($lista) as $i => $e) { renderEdificioInfra($i, is_array($e) ? $e : [], $cat); }
    echo '</div><button type="button" id="btnAddEdificio" class="btn btn-outline-primary btn-sm mt-2"><i class="fa-solid fa-plus me-1"></i>Agregar edificio</button>';
    echo '<template id="tplEdificio">'; renderEdificioInfra('__IDX__', [], $cat); echo '</template></div>';
}

/* ---------- filas para la exportación a Excel ---------- */
function infraExcelFilas(array $vals): array {
    $cat = infraCat(); $g = []; $q = '';
    foreach (infraSecciones() as $sec) {
        foreach ($sec['campos'] as $c) {
            $t = $c['t'];
            if ($t === 'q') { $q = $c['l']; continue; }
            if ($t === 'edificios') { continue; }
            if ($t === 'tabla') {
                foreach ($c['filas'] as $fk => $fl) {
                    foreach ($c['cols'] as $ck => $cl) {
                        $g[] = [$sec['titulo'], $q, $fl . ' / ' . $cl, (int)($vals[$c['p'] . '_' . $fk . '_' . $ck] ?? 0)];
                    }
                }
                continue;
            }
            $v = $vals[$c['k']] ?? '';
            if ($t === 'checkbox') { $v = $v == 1 ? 'Sí' : 'No'; }
            elseif ($t === 'select') { $v = $c['o'][$v] ?? $v; }
            elseif ($t === 'number') { $v = (int)$v; }
            $g[] = [$sec['titulo'], $q, $c['l'], $v];
        }
    }
    $lista = json_decode($vals['edificios'] ?? '[]', true); if (!is_array($lista)) { $lista = []; }
    $lab = function (string $k, array $sel, string $otro) use ($cat) {
        return implode(', ', array_map(fn($x) => ($x === 'otro' && $otro !== '') ? 'Otro: ' . $otro : ($cat[$k][$x] ?? $x), $sel));
    };
    $ed = [];
    foreach ($lista as $e) {
        $ed[] = [
            $e['nombre'] ?? '', (int)($e['niveles'] ?? 0), $e['espacios'] ?? '',
            $lab('paredes', (array)($e['paredes'] ?? []), $e['paredes_otro'] ?? ''),
            $lab('techos', (array)($e['techos'] ?? []), $e['techos_otro'] ?? ''),
            $lab('pisos', (array)($e['pisos'] ?? []), $e['pisos_otro'] ?? ''),
            count((array)($e['problemas'] ?? [])),
            $lab('problemas', (array)($e['problemas'] ?? []), ''),
        ];
    }
    return ['general' => $g, 'edificios' => $ed];
}