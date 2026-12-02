<?php
require __DIR__ . '/../../layouts/header.php';
require __DIR__ . '/../../layouts/sidebar.php';
require __DIR__ . '/../_menu.php';
?>
<h4 class="mb-3"><?= e($titulo) ?></h4>

<div class="card"><div class="card-body">
<form method="POST" action="<?= e(url(($habitacion ? 'hospitalizacion-habitacion-actualizar' : 'hospitalizacion-habitacion-guardar'))) ?>" class="row g-3">
    <?= campoCsrf() ?>
    <?php if ($habitacion): ?>
        <input type="hidden" name="id_habitacion" value="<?= (int) $habitacion['id_habitacion'] ?>">
    <?php endif; ?>

    <div class="col-md-4">
        <label class="form-label">Área *</label>
        <select name="id_area" class="form-select" required>
            <option value="">Seleccione</option>
            <?php foreach ($areas as $a): ?>
                <option value="<?= (int) $a['id_area'] ?>" <?= ($habitacion['id_area'] ?? 0) == $a['id_area'] ? 'selected' : '' ?>><?= e($a['nombre']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-2">
        <label class="form-label">Número *</label>
        <input type="text" name="numero" class="form-control" required maxlength="10" value="<?= e($habitacion['numero'] ?? '') ?>">
    </div>
    <div class="col-md-2">
        <label class="form-label">Tipo *</label>
        <select name="tipo" class="form-select" required>
            <?php foreach ($tipos as $t): ?>
                <option value="<?= e($t) ?>" <?= ($habitacion['tipo'] ?? '') === $t ? 'selected' : '' ?>><?= e(ucfirst(strtolower($t))) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-2">
        <label class="form-label">Capacidad (camas) *</label>
        <input type="number" name="capacidad" class="form-control" required min="1" max="20" value="<?= e($habitacion['capacidad'] ?? '1') ?>">
    </div>
    <div class="col-md-2">
        <label class="form-label">Tarifa por día</label>
        <input type="number" name="tarifa_dia" class="form-control" min="0" step="0.01" value="<?= e($habitacion['tarifa_dia'] ?? '0.00') ?>">
    </div>
    <div class="col-12">
        <div class="form-check">
            <input type="checkbox" name="estado" id="estado" class="form-check-input" <?= (!$habitacion || $habitacion['estado']) ? 'checked' : '' ?>>
            <label for="estado" class="form-check-label">Activo</label>
        </div>
    </div>
    <div class="col-12">
        <button class="btn btn-primary">Guardar</button>
        <a href="<?= e(url('hospitalizacion-habitaciones')) ?>" class="btn btn-secondary">Cancelar</a>
    </div>
</form>
</div></div>
<?php require __DIR__ . '/../../layouts/footer.php'; ?>
