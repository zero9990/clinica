<?php
require __DIR__ . '/../../layouts/header.php';
require __DIR__ . '/../../layouts/sidebar.php';
require __DIR__ . '/../_menu.php';
?>
<h4 class="mb-3"><?= e($titulo) ?></h4>

<div class="card"><div class="card-body">
<form method="POST" action="<?= e(url(($cama ? 'hospitalizacion-cama-actualizar' : 'hospitalizacion-cama-guardar'))) ?>" class="row g-3">
    <?= campoCsrf() ?>
    <?php if ($cama): ?>
        <input type="hidden" name="id_cama" value="<?= (int) $cama['id_cama'] ?>">
    <?php endif; ?>

    <div class="col-md-6">
        <label class="form-label">Habitación *</label>
        <select name="id_habitacion" class="form-select" required>
            <option value="">Seleccione</option>
            <?php foreach ($habitaciones as $h): ?>
                <option value="<?= (int) $h['id_habitacion'] ?>" <?= ($cama['id_habitacion'] ?? 0) == $h['id_habitacion'] ? 'selected' : '' ?>>
                    <?= e($h['area'] . ' · Hab. ' . $h['numero'] . ' (capacidad ' . $h['capacidad'] . ')') ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-3">
        <label class="form-label">Código *</label>
        <input type="text" name="codigo" class="form-control text-uppercase" required maxlength="10" placeholder="A" value="<?= e($cama['codigo'] ?? '') ?>">
    </div>
    <?php if (!$cama): ?>
        <div class="col-md-3">
            <label class="form-label">Estado inicial</label>
            <select name="estado" class="form-select">
                <?php foreach ($estadosManuales as $em): ?>
                    <option value="<?= e($em) ?>"><?= e(Cama::ESTADOS[$em][0]) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    <?php else: ?>
        <div class="col-md-3">
            <label class="form-label">Estado</label>
            <input type="text" class="form-control" disabled value="<?= e(Cama::ESTADOS[$cama['estado']][0]) ?>">
            <small class="text-muted">Se cambia desde el mapa de camas.</small>
        </div>
    <?php endif; ?>
    <div class="col-12">
        <button class="btn btn-primary">Guardar</button>
        <a href="<?= e(url('hospitalizacion-camas')) ?>" class="btn btn-secondary">Cancelar</a>
    </div>
</form>
</div></div>
<?php require __DIR__ . '/../../layouts/footer.php'; ?>
