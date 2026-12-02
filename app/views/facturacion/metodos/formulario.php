<?php
require __DIR__ . '/../../layouts/header.php';
require __DIR__ . '/../../layouts/sidebar.php';
require __DIR__ . '/../_menu.php';
?>
<h4 class="mb-3"><?= e($titulo) ?></h4>

<div class="card"><div class="card-body">
<form method="POST" action="<?= e(url(($metodo ? 'facturacion-metodo-actualizar' : 'facturacion-metodo-guardar'))) ?>" class="row g-3">
    <?= campoCsrf() ?>
    <?php if ($metodo): ?>
        <input type="hidden" name="id_metodo_pago" value="<?= (int) $metodo['id_metodo_pago'] ?>">
    <?php endif; ?>

    <div class="col-md-6">
        <label class="form-label">Nombre *</label>
        <input type="text" name="nombre" class="form-control" required maxlength="40" value="<?= e($metodo['nombre'] ?? '') ?>">
    </div>
    <div class="col-12">
        <div class="form-check form-check-inline">
            <input type="checkbox" name="requiere_referencia" id="requiere_referencia" class="form-check-input" <?= !empty($metodo['requiere_referencia']) ? 'checked' : '' ?>>
            <label for="requiere_referencia" class="form-check-label">Pide número de referencia (voucher, operación)</label>
        </div>
        <div class="form-check form-check-inline">
            <input type="checkbox" name="estado" id="estado" class="form-check-input" <?= (!$metodo || $metodo['estado']) ? 'checked' : '' ?>>
            <label for="estado" class="form-check-label">Activo</label>
        </div>
    </div>
    <div class="col-12">
        <button class="btn btn-primary">Guardar</button>
        <a href="<?= e(url('facturacion-metodos')) ?>" class="btn btn-secondary">Cancelar</a>
    </div>
</form>
</div></div>
<?php require __DIR__ . '/../../layouts/footer.php'; ?>
