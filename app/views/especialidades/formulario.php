<?php
require __DIR__ . '/../layouts/header.php';
require __DIR__ . '/../layouts/sidebar.php';
?>
<h4 class="mb-3"><?= e($titulo) ?></h4>

<div class="card"><div class="card-body">
<form method="POST" action="<?= e(url(($especialidad ? 'especialidad-actualizar' : 'especialidad-guardar'))) ?>" class="row g-3">
    <?= campoCsrf() ?>
    <?php if ($especialidad): ?>
        <input type="hidden" name="id_especialidad" value="<?= (int) $especialidad['id_especialidad'] ?>">
    <?php endif; ?>

    <div class="col-md-6">
        <label class="form-label">Nombre *</label>
        <input type="text" name="nombre" class="form-control" required maxlength="80" value="<?= e(old('nombre', $especialidad['nombre'] ?? '')) ?>">
    </div>
    <div class="col-md-6">
        <label class="form-label">Descripción</label>
        <input type="text" name="descripcion" class="form-control" maxlength="200" value="<?= e(old('descripcion', $especialidad['descripcion'] ?? '')) ?>">
    </div>
    <div class="col-12">
        <div class="form-check">
            <input type="checkbox" name="estado" id="estado" class="form-check-input" <?= oldCheck('estado', !$especialidad || $especialidad['estado']) ? 'checked' : '' ?>>
            <label for="estado" class="form-check-label">Activa</label>
        </div>
    </div>
    <div class="col-12">
        <button class="btn btn-primary">Guardar</button>
        <a href="<?= e(url('especialidades')) ?>" class="btn btn-secondary">Cancelar</a>
    </div>
</form>
</div></div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>