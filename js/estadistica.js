document.addEventListener('DOMContentLoaded', function () {
    const currentYear = new Date().getFullYear();
    const footerYear = document.getElementById('footer-year');
    if (footerYear) footerYear.textContent = currentYear;

    cargarEstadisticas();
});

function texto(id, value) {
    const node = document.getElementById(id);
    if (node) {
        node.textContent = value;
    }
}

function renderListaRecientes(items) {
    const target = document.getElementById('lista_recientes');
    if (!target) return;

    if (!items || items.length === 0) {
        target.innerHTML = '<li class="list-group-item">No hay docentes recientes</li>';
        return;
    }

    target.innerHTML = items.map((item) => {
        const fullName = `${item.apellido_paterno} ${item.nombre}`;
        const urlConsulta = `consulta.php?buscar=${encodeURIComponent(fullName)}`;

        return `
            <li class="list-group-item d-flex justify-content-between align-items-center">
                <span>${fullName}</span>
                <a href="${urlConsulta}" class="btn btn-sm btn-outline-primary">Ver</a>
            </li>`;
    }).join('');
}

function renderListaVencer(items) {
    const target = document.getElementById('lista_vencer');
    if (!target) return;

    if (!items || items.length === 0) {
        target.innerHTML = '<li class="list-group-item">No hay vencimientos próximos</li>';
        return;
    }

    target.innerHTML = items.map((item) => {
        const fullName = `${item.apellido_paterno} ${item.nombre}`;
        const urlConsulta = `consulta.php?buscar=${encodeURIComponent(fullName)}`;

        const dias = Number(item.dias_restantes || 0);
        const badgeClass = dias < 30 ? 'badge-soft-danger' : 'badge-soft-warning';

        return `
            <li class="list-group-item d-flex justify-content-between align-items-center">
                <div>
                    <span class="fw-bold">${fullName}</span><br>
                    <small class="text-muted">${item.tipo}</small>
                </div>
                <div class="text-end">
                    <span class="badge ${badgeClass} rounded-pill mb-1">${dias} días</span><br>
                    <a href="${urlConsulta}" class="btn btn-sm btn-outline-primary">Ver</a>
                </div>
            </li>`;
    }).join('');
}

const palette = ['#0d6efd', '#22c55e', '#ef4444', '#f59e0b', '#06b6d4', '#8b5cf6', '#14b8a6', '#e11d48', '#84cc16', '#6366f1'];
const chartRegistry = {};

function renderPie(id, labels, values, title) {
    const canvas = document.getElementById(id);
    if (!canvas) return;

    if (chartRegistry[id]) {
        chartRegistry[id].destroy();
    }

    const hasData = values && values.some((v) => Number(v) > 0);
    if (!hasData) {
        const parent = canvas.parentElement;
        parent.innerHTML = '<div class="alert alert-info mb-0">No hay datos suficientes para mostrar el grafico.</div>';
        return;
    }

    chartRegistry[id] = new Chart(canvas, {
        type: 'pie',
        data: {
            labels,
            datasets: [{
                data: values,
                backgroundColor: palette,
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'bottom' },
                title: {
                    display: !!title,
                    text: title
                }
            }
        }
    });
}

function renderBarHorizontal(id, labels, values, title) {
    const canvas = document.getElementById(id);
    if (!canvas) return;

    if (chartRegistry[id]) {
        chartRegistry[id].destroy();
    }

    const hasData = values && values.some((v) => Number(v) > 0);
    if (!hasData) {
        const parent = canvas.parentElement;
        parent.innerHTML = '<div class="alert alert-info mb-0">No hay datos suficientes para mostrar el grafico.</div>';
        return;
    }

    chartRegistry[id] = new Chart(canvas, {
        type: 'bar',
        data: {
            labels,
            datasets: [{
                label: 'Horas promedio',
                data: values,
                backgroundColor: '#0d6efd'
            }]
        },
        options: {
            indexAxis: 'y',
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                title: {
                    display: !!title,
                    text: title
                }
            },
            scales: {
                x: {
                    beginAtZero: true
                }
            }
        }
    });
}

async function cargarEstadisticas() {
    try {
        const response = await fetch('controlador/obtener_estadisticas.php', {
            headers: { 'Accept': 'application/json' }
        });

        const payload = await response.json();
        if (!response.ok || !payload.ok) {
            throw new Error(payload.error || 'No fue posible cargar la informacion');
        }

        const k = payload.kpis;
        texto('docente_global', k.docente_global ?? 0);
        texto('docente_global_activos', k.docente_global_activos ?? 0);
        texto('registrados_actual_activos', k.registrados_actual_activos ?? 0);
        texto('total_actual', k.total_actual ?? 0);
        texto('registrados_anterior_activos', k.registrados_anterior_activos ?? 0);
        texto('total_anterior', k.total_anterior ?? 0);
        texto('activos_docentes', k.activos_docentes ?? 0);
        texto('total_docentes', k.total_docentes ?? 0);
        texto('total_invesmx', k.total_invesmx ?? 0);
        texto('activos_invesmx', k.activos_invesmx ?? 0);
        texto('total_postdoc', k.total_postdoc ?? 0);
        texto('activos_postdoc', k.activos_postdoc ?? 0);
        texto('total_snii', k.total_snii ?? 0);
        texto('porcentaje_snii', k.porcentaje_snii ?? 0);
        texto('total_prodep', k.total_prodep ?? 0);
        texto('porcentaje_prodep', k.porcentaje_prodep ?? 0);
        texto('total_ambos', k.total_ambos ?? 0);
        texto('ptc_doctorado', k.ptc_doctorado ?? 0);
        texto('ptc_maestria', k.ptc_maestria ?? 0);
        texto('total_ptc', k.total_ptc ?? 0);
        texto('total_pxa', k.total_pxa ?? 0);
        texto('total_tecnicos', k.total_tecnicos ?? 0);
        texto('total_programas', k.total_programas ?? 0);
        texto('total_areas_v2', k.total_areas ?? 0);
        texto('promedio_horas', k.promedio_horas ?? 0);

        renderListaRecientes(payload.listas.docentes_recientes || []);
        renderListaVencer(payload.listas.docentes_por_vencer || []);

        const g = payload.graficas;
        renderPie('chart_nivel_snii', g.nivel_snii.labels, g.nivel_snii.values, 'Distribucion por nivel SNII');
        renderPie('chart_prodep', g.distribucion_prodep.labels, g.distribucion_prodep.values, 'Distribucion PRODEP');
        renderPie('chart_snii', g.distribucion_snii.labels, g.distribucion_snii.values, 'Distribucion SNII');
        renderPie('chart_grado', g.grado.labels, g.grado.values, 'Nivel de habilitacion');
        renderPie('chart_actividad', g.actividad.labels, g.actividad.values, 'Estado de actividad');
        renderBarHorizontal('chart_horas', g.horas_programa.labels, g.horas_programa.values, 'Horas por programa');
    } catch (error) {
        console.error(error);
        const wrapper = document.querySelector('main.container');
        if (wrapper) {
            wrapper.insertAdjacentHTML(
                'afterbegin',
                '<div class="alert alert-danger">No se pudieron cargar las estadisticas. Verifica la conexion de base de datos.</div>'
            );
        }
    }
}