<?php
require __DIR__ . '/../layouts/header.php';
require __DIR__ . '/../layouts/sidebar.php';
?>
<h4 class="mb-3"><?= e($titulo) ?></h4>

<div class="card mb-3"><div class="card-body">
    <strong><?= e($cita['paciente']) ?></strong> <span class="text-muted">(<?= e($cita['numero_documento']) ?>)</span><br>
    <small>Cita: <?= e($cita['fecha_cita'] . ' ' . substr($cita['hora_inicio'], 0, 5)) ?> · Doctor: <?= e($cita['medico']) ?>
        · Estado: <?= e($cita['estado']) ?><?= $cita['motivo'] ? ' · Motivo: ' . e($cita['motivo']) : '' ?></small>
</div></div>

<div class="card"><div class="card-body">
<form method="POST" action="<?= e(url('triaje-guardar')) ?>" class="row g-3">
    <?= campoCsrf() ?>
    <input type="hidden" name="id_cita" value="<?= (int) $cita['id_cita'] ?>">

    <?php // Signos vitales: la lista (etiqueta, paso, mín, máx, valor) la arma TriajeController::camposVitales ?>
    <?php foreach ($campos as $f): ?>
        <div class="col-md-3">
            <?php if ($f['calculado']): ?>
                <label class="form-label"><?= e($f['etiqueta']) ?></label>
                <input type="text" id="<?= e($f['nombre']) ?>" class="form-control" readonly value="<?= e($f['valor']) ?>">
            <?php else: ?>
                <label class="form-label"><?= e($f['etiqueta']) ?> *</label>
                <input type="number" name="<?= e($f['nombre']) ?>" id="<?= e($f['nombre']) ?>" class="form-control" required
                       step="<?= e($f['paso']) ?>" min="<?= e($f['min']) ?>" max="<?= e($f['max']) ?>" value="<?= e($f['valor']) ?>">
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
    <div class="col-md-3">
        <label class="form-label">Prioridad *</label>
        <select name="nivel_prioridad" class="form-select" required>
            <option value="">Seleccione</option>
            <?php foreach ($prioridades as $valor => [$texto, $color]): ?>
                <option value="<?= e($valor) ?>" <?= ($triaje['nivel_prioridad'] ?? '') === $valor ? 'selected' : '' ?>>
                    <?= e($valor) ?> - <?= e($texto) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-6">
        <label class="form-label">Observaciones</label>
        <input type="text" name="observaciones" class="form-control" maxlength="255" value="<?= e($triaje['observaciones'] ?? '') ?>">
    </div>

    <div class="col-12">
        <div class="form-check">
            <input type="checkbox" class="form-check-input" name="pasar_atencion" value="1" id="pasar_atencion">
            <label class="form-check-label" for="pasar_atencion">Enviar a consulta (la cita pasa a "En atención")</label>
        </div>
    </div>
    <div class="col-12">
        <button class="btn btn-primary">Guardar</button>
        <a href="<?= e(url('triaje')) ?>" class="btn btn-secondary">Cancelar</a>
    </div>
</form>
</div></div>

<script>
// Muestra el IMC mientras se escribe (el valor real se calcula en el servidor)
const peso = document.getElementById('peso_kg'), talla = document.getElementById('talla_cm'), imc = document.getElementById('imc');
const calcularImc = () => {
    const p = parseFloat(peso.value), t = parseFloat(talla.value) / 100;
    imc.value = p > 0 && t > 0 ? (p / (t * t)).toFixed(2) : '';
};
peso.addEventListener('input', calcularImc);
talla.addEventListener('input', calcularImc);
</script>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
