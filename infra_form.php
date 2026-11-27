<?php
// Parcial de la pestaña Infraestructura. Requiere $conn e infraestructura_campos.php
$infra_valores = cargarInfra($conn);
?>
<style>
    .infra-tabla input { min-width: 80px; }
    details.edificio > summary { cursor: pointer; }
</style>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="text-primary"><i class="fa-solid fa-building me-2"></i> Anexo de Infraestructura 911.9I <small class="text-muted fs-6">Ciclo escolar 2026-2027</small></h4>
    <button type="submit" form="formInfra" class="btn btn-primary shadow-sm btn-guardar-infra">
        <i class="fa-solid fa-floppy-disk me-2"></i>Guardar Cambios
    </button>
</div>

<form id="formInfra" autocomplete="off">
    <?php foreach (infraSecciones() as $sec): ?>
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-primary text-white fw-bold"><?= h($sec['titulo']) ?></div>
            <div class="card-body">
                <div class="row g-3">
                    <?php foreach ($sec['campos'] as $campo) { renderCampoInfra($campo, $infra_valores); } ?>
                </div>
            </div>
        </div>
    <?php endforeach; ?>

    <div class="text-end mb-4">
        <button type="submit" class="btn btn-primary shadow-sm btn-guardar-infra">
            <i class="fa-solid fa-floppy-disk me-2"></i>Guardar Cambios
        </button>
    </div>
</form>

<script>
(function () {
    const form = document.getElementById('formInfra');

    /* ---- Totales automáticos de las tablas ---- */
    function recalc(t) {
        const sf = t.dataset.sumfila, sc = t.dataset.sumcol;
        if (sf) {
            t.querySelectorAll('tr[data-fila]').forEach(tr => {
                let s = 0;
                tr.querySelectorAll('input').forEach(i => { if (i.dataset.col !== sf) s += parseInt(i.value, 10) || 0; });
                const o = tr.querySelector('input[data-col="' + sf + '"]');
                if (o) o.value = s;
            });
        }
        if (sc) {
            const cols = [...new Set([...t.querySelectorAll('input')].map(i => i.dataset.col))];
            cols.forEach(col => {
                let s = 0, out = null;
                t.querySelectorAll('tr[data-fila]').forEach(tr => {
                    const i = tr.querySelector('input[data-col="' + col + '"]');
                    if (!i) return;
                    if (tr.dataset.fila === sc) out = i; else s += parseInt(i.value, 10) || 0;
                });
                if (out) out.value = s;
            });
        }
    }
    document.querySelectorAll('.infra-tabla').forEach(t => {
        recalc(t);
        t.addEventListener('input', () => recalc(t));
    });

    /* ---- Edificios: agregar / quitar ---- */
    const lista = document.getElementById('listaEdificios');
    const tpl = document.getElementById('tplEdificio');
    const totalEd = document.getElementById('f_total_edificios');
    let idx = lista.querySelectorAll('details.edificio').length;

    function syncTotal() { if (totalEd) totalEd.value = lista.querySelectorAll('details.edificio').length; }

    document.getElementById('btnAddEdificio').addEventListener('click', () => {
        lista.insertAdjacentHTML('beforeend', tpl.innerHTML.split('__IDX__').join(idx++));
        const d = lista.lastElementChild;
        d.open = true;
        d.querySelector('.ed-nombre').focus();
        syncTotal();
    });
    lista.addEventListener('click', e => {
        const b = e.target.closest('.btn-quitar-edificio');
        if (!b) return;
        if (!confirm('¿Quitar este edificio?')) return;
        b.closest('details.edificio').remove();
        syncTotal();
    });
    lista.addEventListener('input', e => {
        if (e.target.matches('.ed-nombre')) {
            e.target.closest('details').querySelector('.ed-titulo').textContent = e.target.value || 'Nuevo edificio';
        }
    });

    /* ---- Guardar por AJAX (sin recargar: así no se dispara el "unload" que cierra la sesión) ---- */
    form.addEventListener('submit', async function (e) {
        e.preventDefault();

        const conf = await Swal.fire({
            icon: 'question',
            title: '¿Guardar cambios?',
            text: 'Se guardará la información de infraestructura en la base de datos.',
            showCancelButton: true,
            confirmButtonText: 'Sí, guardar',
            cancelButtonText: 'Cancelar'
        });
        if (!conf.isConfirmed) return;

        const btns = document.querySelectorAll('.btn-guardar-infra');
        btns.forEach(b => b.disabled = true);
        try {
            const resp = await fetch('procesar_infraestructura', {
                method: 'POST',
                body: new FormData(form),
                credentials: 'same-origin'
            });
            const data = await resp.json();

            if (resp.status === 401) {
                await Swal.fire({ icon: 'warning', title: 'Sesión expirada', text: data.mensaje });
                window.location.href = 'login.php';
                return;
            }
            Swal.fire({
                icon: data.ok ? 'success' : 'error',
                title: data.ok ? 'Guardado' : 'No se pudo guardar',
                text: data.mensaje,
                timer: data.ok ? 2000 : undefined,
                showConfirmButton: !data.ok
            });
        } catch (err) {
            Swal.fire({ icon: 'error', title: 'Error', text: 'No se pudo conectar con el servidor.' });
        } finally {
            btns.forEach(b => b.disabled = false);
        }
    });
})();
</script>