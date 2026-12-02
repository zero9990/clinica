<?php
require __DIR__ . '/../layouts/header.php';
require __DIR__ . '/../layouts/sidebar.php';
?>
<h4 class="mb-3"><?= e($titulo) ?></h4>

<div class="card"><div class="card-body">
<form method="POST" action="<?= e(url(($paciente ? 'paciente-actualizar' : 'paciente-guardar'))) ?>" class="row g-3">
    <?= campoCsrf() ?>
    <?php if ($paciente): ?>
        <input type="hidden" name="id_paciente" value="<?= (int) $paciente['id_paciente'] ?>">
    <?php endif; ?>

    <div class="col-md-4">
        <label class="form-label">Tipo de documento *</label>
        <select name="id_tipo_documento" class="form-select" required>
            <option value="">Seleccione</option>
            <?php foreach ($tiposDocumento as $t): ?>
                <option value="<?= (int) $t['id_tipo_documento'] ?>" <?= old('id_tipo_documento', $paciente['id_tipo_documento'] ?? 0) == $t['id_tipo_documento'] ? 'selected' : '' ?>>
                    <?= e($t['abreviatura'] . ' - ' . $t['nombre']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-4">
        <label class="form-label">Número de documento *</label>
        <input type="text" name="numero_documento" class="form-control" required value="<?= e(old('numero_documento', $paciente['numero_documento'] ?? '')) ?>">
    </div>
    <div class="col-md-4">
        <label class="form-label">Fecha de nacimiento *</label>
        <input type="date" name="fecha_nacimiento" class="form-control" required value="<?= e(old('fecha_nacimiento', $paciente['fecha_nacimiento'] ?? '')) ?>">
    </div>
    <div class="col-md-4">
        <label class="form-label">Nombres *</label>
        <input type="text" name="nombres" class="form-control" required value="<?= e(old('nombres', $paciente['nombres'] ?? '')) ?>">
    </div>
    <div class="col-md-4">
        <label class="form-label">Apellido paterno *</label>
        <input type="text" name="apellido_paterno" class="form-control" required value="<?= e(old('apellido_paterno', $paciente['apellido_paterno'] ?? '')) ?>">
    </div>
    <div class="col-md-4">
        <label class="form-label">Apellido materno</label>
        <input type="text" name="apellido_materno" class="form-control" value="<?= e(old('apellido_materno', $paciente['apellido_materno'] ?? '')) ?>">
    </div>
    <div class="col-md-3">
        <label class="form-label">Sexo *</label>
        <select name="sexo" class="form-select" required>
            <option value="">Seleccione</option>
            <option value="M" <?= old('sexo', $paciente['sexo'] ?? '') === 'M' ? 'selected' : '' ?>>Masculino</option>
            <option value="F" <?= old('sexo', $paciente['sexo'] ?? '') === 'F' ? 'selected' : '' ?>>Femenino</option>
        </select>
    </div>
    <div class="col-md-3">
        <label class="form-label">Teléfono</label>
        <input type="text" name="telefono" class="form-control" value="<?= e(old('telefono', $paciente['telefono'] ?? '')) ?>">
    </div>
    <div class="col-md-6">
        <label class="form-label">Email</label>
        <input type="email" name="email" class="form-control" value="<?= e(old('email', $paciente['email'] ?? '')) ?>">
    </div>
    <div class="col-md-9">
        <label class="form-label">Dirección</label>
        <input type="text" name="direccion" class="form-control" value="<?= e(old('direccion', $paciente['direccion'] ?? '')) ?>">
    </div>
    <div class="col-md-3 d-flex align-items-end">
        <div class="form-check">
            <input type="checkbox" name="estado" id="estado" class="form-check-input" <?= oldCheck('estado', !$paciente || $paciente['estado']) ? 'checked' : '' ?>>
            <label for="estado" class="form-check-label">Activo</label>
        </div>
    </div>
    <div class="col-12">
        <button class="btn btn-primary">Guardar</button>
        <a href="<?= e(url('pacientes')) ?>" class="btn btn-secondary">Cancelar</a>
    </div>
</form>
</div></div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>