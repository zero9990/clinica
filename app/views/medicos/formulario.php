<?php
require __DIR__ . '/../layouts/header.php';
require __DIR__ . '/../layouts/sidebar.php';
?>
<h4 class="mb-3"><?= e($titulo) ?></h4>

<div class="card"><div class="card-body">
<form method="POST" action="<?= e(url(($medico ? 'medico-actualizar' : 'medico-guardar'))) ?>" class="row g-3">
    <?= campoCsrf() ?>
    <?php if ($medico): ?>
        <input type="hidden" name="id_medico" value="<?= (int) $medico['id_medico'] ?>">
    <?php endif; ?>

    <div class="col-md-4">
        <label class="form-label">DNI *</label>
        <input type="text" name="dni" class="form-control" required maxlength="8" pattern="\d{8}" value="<?= e(old('dni', $medico['dni'] ?? '')) ?>">
    </div>
    <div class="col-md-4">
        <label class="form-label">CMP *</label>
        <input type="text" name="cmp" class="form-control" required maxlength="10" value="<?= e(old('cmp', $medico['cmp'] ?? '')) ?>">
    </div>
    <div class="col-md-4">
        <label class="form-label">Especialidad principal *</label>
        <select name="id_especialidad" class="form-select" required>
            <option value="">Seleccione</option>
            <?php foreach ($especialidades as $es): ?>
                <option value="<?= (int) $es['id_especialidad'] ?>" <?= old('id_especialidad', $medico['id_especialidad'] ?? 0) == $es['id_especialidad'] ? 'selected' : '' ?>>
                    <?= e($es['nombre']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-4">
        <label class="form-label">Nombres *</label>
        <input type="text" name="nombres" class="form-control" required value="<?= e(old('nombres', $medico['nombres'] ?? '')) ?>">
    </div>
    <div class="col-md-4">
        <label class="form-label">Apellido paterno *</label>
        <input type="text" name="apellido_paterno" class="form-control" required value="<?= e(old('apellido_paterno', $medico['apellido_paterno'] ?? '')) ?>">
    </div>
    <div class="col-md-4">
        <label class="form-label">Apellido materno</label>
        <input type="text" name="apellido_materno" class="form-control" value="<?= e(old('apellido_materno', $medico['apellido_materno'] ?? '')) ?>">
    </div>
    <div class="col-md-4">
        <label class="form-label">Teléfono</label>
        <input type="text" name="telefono" class="form-control" value="<?= e(old('telefono', $medico['telefono'] ?? '')) ?>">
    </div>
    <div class="col-md-5">
        <label class="form-label">Email</label>
        <input type="email" name="email" class="form-control" value="<?= e(old('email', $medico['email'] ?? '')) ?>">
    </div>
    <div class="col-md-3 d-flex align-items-end">
        <div class="form-check">
            <input type="checkbox" name="estado" id="estado" class="form-check-input" <?= oldCheck('estado', !$medico || $medico['estado']) ? 'checked' : '' ?>>
            <label for="estado" class="form-check-label">Activo</label>
        </div>
    </div>
    <div class="col-12">
        <button class="btn btn-primary">Guardar</button>
        <a href="<?= e(url('medicos')) ?>" class="btn btn-secondary">Cancelar</a>
    </div>
</form>
</div></div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>