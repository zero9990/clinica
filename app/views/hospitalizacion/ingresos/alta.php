<?php
require __DIR__ . '/../../layouts/header.php';
require __DIR__ . '/../../layouts/sidebar.php';
require __DIR__ . '/../_menu.php';

// datetime-local usa "Y-m-dTH:i"
$minAlta = date('Y-m-d\TH:i', strtotime($ingreso['fecha_ingreso']));
?>
<h4 class="mb-3"><?= e($titulo) ?></h4>

<div class="card mb-3"><div class="card-body">
    <strong><?= e($ingreso['paciente']) ?></strong> <span class="text-muted">(<?= e($ingreso['numero_documento']) ?>)</span><br>
    <small>
        <?= e($ingreso['ubicacion']) ?> · Médico: <?= e($ingreso['medico']) ?><br>
        Ingreso: <?= e(substr($ingreso['fecha_ingreso'], 0, 16)) ?> · Motivo: <?= e($ingreso['motivo_ingreso']) ?>
        <?= $ingreso['codigo_cie10'] ? ' · Dx: ' . e($ingreso['codigo_cie10'] . ' ' . $ingreso['diagnostico']) : '' ?>
    </small>
    <?php if ($ingreso['observaciones']): ?>
        <div class="small text-muted mt-1"><?= nl2br(e($ingreso['observaciones'])) ?></div>
    <?php endif; ?>
</div></div>

<div class="card"><div class="card-body">
<form method="POST" action="<?= e(url('hospitalizacion-alta-guardar')) ?>" class="row g-3">
    <?= campoCsrf() ?>
    <input type="hidden" name="id_ingreso" value="<?= (int) $ingreso['id_ingreso'] ?>">

    <div class="col-md-4">
        <label class="form-label">Fecha y hora de alta *</label>
        <input type="datetime-local" name="fecha_alta" class="form-control" required
               min="<?= e($minAlta) ?>" max="<?= date('Y-m-d\TH:i') ?>" value="<?= date('Y-m-d\TH:i') ?>">
    </div>
    <div class="col-md-4">
        <label class="form-label">Tipo de alta *</label>
        <select name="tipo_alta" class="form-select" required>
            <option value="">Seleccione</option>
            <?php foreach ($tiposAlta as $t): ?>
                <option value="<?= e($t) ?>"><?= e(ucfirst(strtolower($t))) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-12">
        <label class="form-label">Observaciones del alta</label>
        <textarea name="observaciones" class="form-control" rows="3"></textarea>
    </div>
    <div class="col-12">
        <button class="btn btn-danger" data-confirmar="¿Confirmar el alta? La cama pasará a limpieza.">Dar de alta</button>
        <a href="<?= e(url('hospitalizacion-ingresos')) ?>" class="btn btn-secondary">Cancelar</a>
    </div>
</form>
</div></div>
<?php require __DIR__ . '/../../layouts/footer.php'; ?>
