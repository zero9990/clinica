<?php
require __DIR__ . '/../../layouts/header.php';
require __DIR__ . '/../../layouts/sidebar.php';
require __DIR__ . '/../_menu.php';
?>
<h4 class="mb-3"><?= e($titulo) ?></h4>

<div class="card"><div class="card-body">
<form method="POST" action="<?= e(url(($area ? 'hospitalizacion-area-actualizar' : 'hospitalizacion-area-guardar'))) ?>" class="row g-3">
    <?= campoCsrf() ?>
    <?php if ($area): ?>
        <input type="hidden" name="id_area" value="<?= (int) $area['id_area'] ?>">
    <?php endif; ?>

    <div class="col-md-6">
        <label class="form-label">Nombre *</label>
        <input type="text" name="nombre" class="form-control" required maxlength="60" placeholder="Medicina general" value="<?= e($area['nombre'] ?? '') ?>">
    </div>
    <div class="col-md-2">
        <label class="form-label">Piso</label>
        <input type="number" name="piso" class="form-control" min="-5" max="100" value="<?= e($area['piso'] ?? '') ?>">
    </div>
    <div class="col-md-12">
        <label class="form-label">Descripción</label>
        <input type="text" name="descripcion" class="form-control" maxlength="200" value="<?= e($area['descripcion'] ?? '') ?>">
    </div>
    <div class="col-12">
        <div class="form-check">
            <input type="checkbox" name="estado" id="estado" class="form-check-input" <?= (!$area || $area['estado']) ? 'checked' : '' ?>>
            <label for="estado" class="form-check-label">Activo</label>
        </div>
    </div>
    <div class="col-12">
        <button class="btn btn-primary">Guardar</button>
        <a href="<?= e(url('hospitalizacion-areas')) ?>" class="btn btn-secondary">Cancelar</a>
    </div>
</form>
</div></div>
<?php require __DIR__ . '/../../layouts/footer.php'; ?>
