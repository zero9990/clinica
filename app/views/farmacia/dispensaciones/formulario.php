<?php
require __DIR__ . '/../../layouts/header.php';
require __DIR__ . '/../../layouts/sidebar.php';
require __DIR__ . '/../_menu.php';
?>
<h4 class="mb-3"><?= e($titulo) ?></h4>

<div class="card"><div class="card-body">
<form method="POST" action="<?= e(url('farmacia-dispensar-guardar')) ?>" class="row g-3">
    <?= campoCsrf() ?>

    <div class="col-md-6">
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
    <div class="col-md-6">
        <label class="form-label">Receta (opcional)</label>
        <!-- Solo muestra ítems de receta del paciente elegido -->
        <select name="id_detalle_receta" class="form-select" data-depende="id_paciente">
            <option value="">Sin receta</option>
            <?php foreach ($recetas as $r): ?>
                <option value="<?= (int) $r['id_detalle_receta'] ?>" data-padre="<?= (int) $r['id_paciente'] ?>">
                    <?= e('Receta ' . $r['numero_receta'] . ' · ' . $r['nombre_comercial'] . ' · pendiente ' . $r['pendiente']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-6">
        <label class="form-label">Medicamento *</label>
        <select name="id_medicamento" id="id_medicamento" class="form-select" required>
            <option value="">Seleccione</option>
            <?php foreach ($medicamentos as $m): ?>
                <option value="<?= (int) $m['id_medicamento'] ?>">
                    <?= e($m['nombre_comercial'] . ' ' . $m['concentracion'] . ' - ' . dinero($m['precio_venta'])) ?>
                    <?= $m['requiere_receta'] ? '(Rx)' : '' ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-6">
        <label class="form-label">Lote * <small class="text-muted">(el primero vence antes)</small></label>
        <!-- Solo muestra lotes disponibles del medicamento elegido, ordenados por vencimiento -->
        <select name="id_lote" class="form-select" required data-depende="id_medicamento">
            <option value="">Seleccione</option>
            <?php foreach ($lotes as $l): ?>
                <option value="<?= (int) $l['id_lote'] ?>" data-padre="<?= (int) $l['id_medicamento'] ?>">
                    <?= e('Lote ' . $l['numero_lote'] . ' · vence ' . $l['fecha_vencimiento'] . ' · stock ' . $l['stock_actual']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-3">
        <label class="form-label">Cantidad *</label>
        <input type="number" name="cantidad" class="form-control" required min="1" step="1" value="1">
    </div>
    <div class="col-md-3">
        <label class="form-label">Tipo *</label>
        <select name="tipo" class="form-select" required>
            <?php foreach ($tipos as $t): ?>
                <option value="<?= e($t) ?>"><?= e(str_replace('_', ' ', $t)) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-6">
        <label class="form-label">Observaciones</label>
        <input type="text" name="observaciones" class="form-control" maxlength="255">
    </div>
    <div class="col-12">
        <button class="btn btn-success">Dispensar</button>
        <a href="<?= e(url('farmacia-dispensaciones')) ?>" class="btn btn-secondary">Cancelar</a>
    </div>
</form>
</div></div>

<script>
// Al cambiar de medicamento, preselecciona el lote que vence primero
document.getElementById('id_medicamento').addEventListener('change', function () {
    const lote = document.querySelector('select[name="id_lote"]');
    const primero = lote.querySelector('option[data-padre="' + this.value + '"]');
    lote.value = primero ? primero.value : '';
});
</script>
<?php require __DIR__ . '/../../layouts/footer.php'; ?>
