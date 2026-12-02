<?php
require __DIR__ . '/../layouts/header.php';
require __DIR__ . '/../layouts/sidebar.php';
?>
<h4 class="mb-3"><?= e($titulo) ?></h4>

<div class="card"><div class="card-body">
<form method="POST" action="<?= e(url(($seguro ? 'seguro-actualizar' : 'seguro-guardar'))) ?>" class="row g-3">
    <?= campoCsrf() ?>
    <?php if ($seguro): ?>
        <input type="hidden" name="id_seguro" value="<?= (int) $seguro['id_seguro'] ?>">
    <?php endif; ?>

    <div class="col-md-6">
        <label class="form-label">Nombre *</label>
        <input type="text" name="nombre" class="form-control" required maxlength="100" value="<?= e(old('nombre', $seguro['nombre'] ?? '')) ?>">
    </div>
    <div class="col-md-3">
        <label class="form-label">Tipo *</label>
        <select name="tipo" class="form-select" required>
            <option value="">Seleccione</option>
            <?php foreach ($tipos as $t): ?>
                <option value="<?= e($t) ?>" <?= old('tipo', $seguro['tipo'] ?? '') === $t ? 'selected' : '' ?>><?= e($t) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-3">
        <label class="form-label">Cobertura (%) *</label>
        <input type="number" name="cobertura" class="form-control" required min="0" max="100" step="0.01" value="<?= e(old('cobertura', $seguro['cobertura_porcentaje'] ?? '0')) ?>">
    </div>
    <div class="col-md-4">
        <label class="form-label">RUC</label>
        <input type="text" name="ruc" class="form-control" maxlength="11" pattern="\d{11}" value="<?= e(old('ruc', $seguro['ruc'] ?? '')) ?>">
    </div>
    <div class="col-md-4">
        <label class="form-label">Teléfono</label>
        <input type="text" name="telefono" class="form-control" value="<?= e(old('telefono', $seguro['telefono'] ?? '')) ?>">
    </div>
    <div class="col-md-4">
        <label class="form-label">Email</label>
        <input type="email" name="email" class="form-control" value="<?= e(old('email', $seguro['email'] ?? '')) ?>">
    </div>
    <div class="col-12">
        <div class="form-check">
            <input type="checkbox" name="estado" id="estado" class="form-check-input" <?= oldCheck('estado', !$seguro || $seguro['estado']) ? 'checked' : '' ?>>
            <label for="estado" class="form-check-label">Activo</label>
        </div>
    </div>
    <div class="col-12">
        <button class="btn btn-primary">Guardar</button>
        <a href="<?= e(url('seguros')) ?>" class="btn btn-secondary">Cancelar</a>
    </div>
</form>
</div></div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>