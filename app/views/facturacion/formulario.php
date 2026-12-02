<?php
require __DIR__ . '/../layouts/header.php';
require __DIR__ . '/../layouts/sidebar.php';
require __DIR__ . '/_menu.php';
?>
<h4 class="mb-3"><?= e($titulo) ?></h4>

<?php if (!$tipos || !$metodos): ?>
    <div class="alert alert-warning">
        Faltan <?= !$tipos ? 'tipos de comprobante' : '' ?><?= !$tipos && !$metodos ? ' y ' : '' ?><?= !$metodos ? 'métodos de pago' : '' ?> activos.
        Ejecuta "SQL pendiente.sql" o pide al administrador que los registre.
    </div>
<?php endif; ?>

<form method="POST" action="<?= e(url('facturacion-emitir-guardar')) ?>">
    <?= campoCsrf() ?>
<div class="card mb-3"><div class="card-body row g-3">
    <div class="col-md-3">
        <label class="form-label">Tipo de comprobante *</label>
        <select name="id_tipo_comprobante" id="id_tipo_comprobante" class="form-select" required>
            <?php foreach ($tipos as $t): ?>
                <option value="<?= (int) $t['id_tipo_comprobante'] ?>"
                        data-factura="<?= $t['codigo_sunat'] === Comprobante::CODIGO_FACTURA ? 1 : 0 ?>">
                    <?= e($t['nombre'] . ' (' . Comprobante::serieDe($t) . ')') ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-5">
        <label class="form-label">Paciente *</label>
        <select name="id_paciente" id="id_paciente" class="form-select" required>
            <option value="">Seleccione</option>
            <?php foreach ($pacientes as $p): ?>
                <option value="<?= (int) $p['id_paciente'] ?>">
                    <?= e($p['numero_documento'] . ' - ' . $p['apellido_paterno'] . ' ' . $p['apellido_materno'] . ', ' . $p['nombres']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-4">
        <label class="form-label">Cita (opcional)</label>
        <!-- Solo muestra citas del paciente elegido (dashboard.js) -->
        <select name="id_cita" class="form-select" data-depende="id_paciente">
            <option value="">Sin cita</option>
            <?php foreach ($citas as $c): ?>
                <option value="<?= (int) $c['id_cita'] ?>" data-padre="<?= (int) $c['id_paciente'] ?>">
                    <?= e($c['fecha_cita'] . ' ' . substr($c['hora_inicio'], 0, 5) . ' - ' . $c['especialidad']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <!-- Solo para factura -->
    <div class="col-md-3 solo-factura">
        <label class="form-label">RUC *</label>
        <input type="text" name="ruc_cliente" class="form-control" maxlength="11" pattern="\d{11}">
    </div>
    <div class="col-md-9 solo-factura">
        <label class="form-label">Razón social *</label>
        <input type="text" name="razon_social_cliente" class="form-control" maxlength="150">
    </div>

    <div class="col-md-3">
        <label class="form-label">Método de pago *</label>
        <select name="id_metodo_pago" id="id_metodo_pago" class="form-select" required>
            <?php foreach ($metodos as $m): ?>
                <option value="<?= (int) $m['id_metodo_pago'] ?>" data-referencia="<?= (int) $m['requiere_referencia'] ?>">
                    <?= e($m['nombre']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-3" id="bloque_referencia">
        <label class="form-label">Referencia de pago *</label>
        <input type="text" name="referencia_pago" id="referencia_pago" class="form-control" maxlength="50" placeholder="N° operación / voucher">
    </div>
</div></div>

<div class="card mb-3"><div class="card-body">
    <h6 class="card-title"><i class="bi bi-capsule"></i> Medicamentos dispensados por cobrar</h6>
    <!-- Los medicamentos solo se cobran desde dispensaciones de venta reales (cada una, una sola vez) -->
    <div id="sin_paciente_disp" class="small text-muted">Elige el paciente para ver sus dispensaciones pendientes de cobro.</div>
    <div id="vacio_disp" class="small text-muted" hidden>Este paciente no tiene dispensaciones pendientes de cobro.</div>
    <table class="table table-sm align-middle mb-0" id="tabla_disp" hidden>
        <thead><tr><th style="width:4%"></th><th>Medicamento</th><th>Fecha</th><th class="text-end">Cant.</th><th class="text-end">P. unit.</th><th class="text-end">Importe</th></tr></thead>
        <tbody>
        <?php foreach ($dispensaciones as $d): ?>
            <tr class="fila-disp" data-paciente="<?= (int) $d['id_paciente'] ?>" hidden>
                <td><input type="checkbox" class="form-check-input disp" name="dispensaciones[]"
                           value="<?= (int) $d['id_dispensacion'] ?>" data-importe="<?= e($d['importe']) ?>"></td>
                <td><?= e($d['nombre_comercial'] . ' ' . $d['concentracion']) ?> <small class="text-muted">(lote <?= e($d['numero_lote']) ?>)</small></td>
                <td><?= e(substr($d['fecha_hora'], 0, 16)) ?></td>
                <td class="text-end"><?= (int) $d['cantidad'] ?></td>
                <td class="text-end"><?= number_format((float) $d['precio_unitario'], 2) ?></td>
                <td class="text-end"><?= number_format((float) $d['importe'], 2) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div></div>

<div class="card mb-3"><div class="card-body">
    <h6 class="card-title">Otros ítems <small class="text-muted">(consulta, procedimiento, hospitalización u otros; deja la descripción vacía si no aplica)</small></h6>
    <div class="table-responsive">
        <table class="table table-sm align-middle" id="tabla_items">
            <thead><tr>
                <th style="width:15%">Tipo</th><th>Descripción</th><th style="width:10%">Cant.</th>
                <th style="width:12%">P. unit.</th><th style="width:12%">Desc.</th><th style="width:12%" class="text-end">Importe</th><th></th>
            </tr></thead>
            <tbody>
                <tr class="fila-item">
                    <td>
                        <select name="tipo_item[]" class="form-select form-select-sm">
                            <?php foreach ($tiposItem as $t): ?>
                                <option value="<?= e($t) ?>"><?= e(ucfirst(strtolower($t))) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                    <td><input type="text" name="descripcion[]" class="form-control form-control-sm" maxlength="200"></td>
                    <td><input type="number" name="cantidad[]" class="form-control form-control-sm calc" min="0.01" step="0.01" value="1" required></td>
                    <td><input type="number" name="precio_unitario[]" class="form-control form-control-sm calc" min="0" step="0.01" value="0" required></td>
                    <td><input type="number" name="descuento[]" class="form-control form-control-sm calc" min="0" step="0.01" value="0"></td>
                    <td class="text-end importe">0.00</td>
                    <td><button type="button" class="btn btn-sm btn-outline-danger quitar"><i class="bi bi-x-lg"></i></button></td>
                </tr>
            </tbody>
        </table>
    </div>
    <button type="button" class="btn btn-sm btn-outline-primary" id="agregar_item"><i class="bi bi-plus-lg"></i> Agregar ítem</button>

    <div class="row justify-content-end mt-3">
        <div class="col-md-4">
            <table class="table table-sm mb-0">
                <tr><td>Op. gravada</td><td class="text-end" id="t_subtotal">0.00</td></tr>
                <tr><td>IGV (<?= e(Comprobante::tasaIgv() * 100) ?>%)</td><td class="text-end" id="t_igv">0.00</td></tr>
                <tr><td>Descuentos</td><td class="text-end" id="t_descuento">0.00</td></tr>
                <tr class="fw-bold fs-5"><td>Total <?= e(ajuste('moneda', 'S/')) ?></td><td class="text-end" id="t_total">0.00</td></tr>
            </table>
            <small class="text-muted"><?= Comprobante::preciosIncluyenIgv() ? 'Los precios incluyen IGV.' : 'Los precios no incluyen IGV.' ?></small>
        </div>
    </div>
</div></div>

<button class="btn btn-primary" <?= (!$tipos || !$metodos) ? 'disabled' : '' ?>>Emitir comprobante</button>
<a href="<?= e(url('facturacion')) ?>" class="btn btn-secondary">Cancelar</a>
</form>

<script>
// Configuración del cálculo (misma que en el servidor)
const IGV = <?= json_encode(Comprobante::tasaIgv()) ?>;
const INCLUYE_IGV = <?= json_encode(Comprobante::preciosIncluyenIgv()) ?>;
const tbody = document.querySelector('#tabla_items tbody');

// Recalcula importes y totales (vista previa; el servidor vuelve a calcular)
function recalcular() {
    let suma = 0, desc = 0;
    tbody.querySelectorAll('.fila-item').forEach(f => {
        const cant = parseFloat(f.querySelector('[name="cantidad[]"]').value) || 0;
        const precio = parseFloat(f.querySelector('[name="precio_unitario[]"]').value) || 0;
        const d = parseFloat(f.querySelector('[name="descuento[]"]').value) || 0;
        const importe = cant * precio - d;
        f.querySelector('.importe').textContent = importe.toFixed(2);
        // Las filas sin descripción no se cobran (el servidor las ignora)
        if (f.querySelector('[name="descripcion[]"]').value.trim() !== '') { suma += importe; desc += d; }
    });
    // Dispensaciones marcadas
    document.querySelectorAll('.disp:checked').forEach(c => { suma += parseFloat(c.dataset.importe) || 0; });
    let subtotal, igv, total;
    if (INCLUYE_IGV) { total = suma; subtotal = total / (1 + IGV); igv = total - subtotal; }
    else { subtotal = suma; igv = subtotal * IGV; total = subtotal + igv; }
    document.getElementById('t_subtotal').textContent = subtotal.toFixed(2);
    document.getElementById('t_igv').textContent = igv.toFixed(2);
    document.getElementById('t_descuento').textContent = desc.toFixed(2);
    document.getElementById('t_total').textContent = total.toFixed(2);
}

// Agrega una fila copiando la primera (vacía)
document.getElementById('agregar_item').addEventListener('click', () => {
    const nueva = tbody.querySelector('.fila-item').cloneNode(true);
    nueva.querySelectorAll('input').forEach(i => i.value = i.name === 'cantidad[]' ? 1 : (i.type === 'number' ? 0 : ''));
    tbody.appendChild(nueva);
    recalcular();
});

// Quitar fila (siempre queda al menos una) y recálculo al escribir
tbody.addEventListener('click', e => {
    const btn = e.target.closest('.quitar');
    if (btn && tbody.querySelectorAll('.fila-item').length > 1) { btn.closest('tr').remove(); recalcular(); }
});
tbody.addEventListener('input', e => { if (e.target.classList.contains('calc') || e.target.name === 'descripcion[]') recalcular(); });

// Dispensaciones: solo se muestran (y se pueden marcar) las del paciente elegido
const selPaciente = document.getElementById('id_paciente');
function filtrarDispensaciones() {
    let visibles = 0;
    document.querySelectorAll('.fila-disp').forEach(f => {
        const mostrar = selPaciente.value !== '' && f.dataset.paciente === selPaciente.value;
        f.hidden = !mostrar;
        if (!mostrar) f.querySelector('.disp').checked = false;
        if (mostrar) visibles++;
    });
    document.getElementById('sin_paciente_disp').hidden = selPaciente.value !== '';
    document.getElementById('vacio_disp').hidden = selPaciente.value === '' || visibles > 0;
    document.getElementById('tabla_disp').hidden = visibles === 0;
    recalcular();
}
selPaciente.addEventListener('change', filtrarDispensaciones);
document.querySelectorAll('.disp').forEach(c => c.addEventListener('change', recalcular));
filtrarDispensaciones();

// Muestra RUC/razón social solo en factura, y la referencia solo si el método la pide
const tipo = document.getElementById('id_tipo_comprobante');
const metodo = document.getElementById('id_metodo_pago');
function mostrarCampos() {
    const esFactura = tipo.selectedOptions[0]?.dataset.factura === '1';
    document.querySelectorAll('.solo-factura').forEach(el => {
        el.hidden = !esFactura;
        el.querySelector('input').required = esFactura;
    });
    const pideRef = metodo.selectedOptions[0]?.dataset.referencia === '1';
    document.getElementById('bloque_referencia').hidden = !pideRef;
    document.getElementById('referencia_pago').required = pideRef;
}
tipo.addEventListener('change', mostrarCampos);
metodo.addEventListener('change', mostrarCampos);
mostrarCampos();
recalcular();
</script>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
