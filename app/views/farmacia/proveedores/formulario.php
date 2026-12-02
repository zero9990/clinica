<?php
require __DIR__ . '/../../layouts/header.php';
require __DIR__ . '/../../layouts/sidebar.php';
require __DIR__ . '/../_menu.php';
?>
<h4 class="mb-3"><?= e($titulo) ?></h4>

<div class="card"><div class="card-body">
<form method="POST" action="<?= e(url(($proveedor ? 'farmacia-proveedor-actualizar' : 'farmacia-proveedor-guardar'))) ?>" class="row g-3">
    <?= campoCsrf() ?>
    <?php if ($proveedor): ?>
        <input type="hidden" name="id_proveedor" value="<?= (int) $proveedor['id_proveedor'] ?>">
    <?php endif; ?>

    <div class="col-md-3">
        <label class="form-label">RUC *</label>
        <input type="text" name="ruc" class="form-control" required maxlength="11" pattern="\d{11}" value="<?= e($proveedor['ruc'] ?? '') ?>">
    </div>
    <div class="col-md-9">
        <label class="form-label">Razón social *</label>
        <input type="text" name="razon_social" class="form-control" required maxlength="150" value="<?= e($proveedor['razon_social'] ?? '') ?>">
    </div>
    <div class="col-md-4">
        <label class="form-label">Contacto</label>
        <input type="text" name="contacto" class="form-control" maxlength="100" value="<?= e($proveedor['contacto'] ?? '') ?>">
    </div>
    <div class="col-md-4">
        <label class="form-label">Teléfono</label>
        <input type="text" name="telefono" class="form-control" maxlength="20" value="<?= e($proveedor['telefono'] ?? '') ?>">
    </div>
    <div class="col-md-4">
        <label class="form-label">Email</label>
        <input type="email" name="email" class="form-control" maxlength="120" value="<?= e($proveedor['email'] ?? '') ?>">
    </div>
    <div class="col-12">
        <label class="form-label">Dirección</label>
        <input type="text" name="direccion" class="form-control" maxlength="200" value="<?= e($proveedor['direccion'] ?? '') ?>">
    </div>
    <div class="col-12">
        <div class="form-check">
            <input type="checkbox" name="estado" id="estado" class="form-check-input" <?= (!$proveedor || $proveedor['estado']) ? 'checked' : '' ?>>
            <label for="estado" class="form-check-label">Activo</label>
        </div>
    </div>
    <div class="col-12">
        <button class="btn btn-primary">Guardar</button>
        <a href="<?= e(url('farmacia-proveedores')) ?>" class="btn btn-secondary">Cancelar</a>
    </div>
</form>
</div></div>
<?php require __DIR__ . '/../../layouts/footer.php'; ?>
