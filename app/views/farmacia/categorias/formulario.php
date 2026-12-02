<?php
require __DIR__ . '/../../layouts/header.php';
require __DIR__ . '/../../layouts/sidebar.php';
require __DIR__ . '/../_menu.php';
?>
<h4 class="mb-3"><?= e($titulo) ?></h4>

<div class="card"><div class="card-body">
<form method="POST" action="<?= e(url(($categoria ? 'farmacia-categoria-actualizar' : 'farmacia-categoria-guardar'))) ?>" class="row g-3">
    <?= campoCsrf() ?>
    <?php if ($categoria): ?>
        <input type="hidden" name="id_categoria" value="<?= (int) $categoria['id_categoria'] ?>">
    <?php endif; ?>

    <div class="col-md-6">
        <label class="form-label">Nombre *</label>
        <input type="text" name="nombre" class="form-control" required maxlength="80" value="<?= e($categoria['nombre'] ?? '') ?>">
    </div>
    <div class="col-md-6">
        <label class="form-label">Descripción</label>
        <input type="text" name="descripcion" class="form-control" maxlength="200" value="<?= e($categoria['descripcion'] ?? '') ?>">
    </div>
    <div class="col-12">
        <div class="form-check">
            <input type="checkbox" name="estado" id="estado" class="form-check-input" <?= (!$categoria || $categoria['estado']) ? 'checked' : '' ?>>
            <label for="estado" class="form-check-label">Activo</label>
        </div>
    </div>
    <div class="col-12">
        <button class="btn btn-primary">Guardar</button>
        <a href="<?= e(url('farmacia-categorias')) ?>" class="btn btn-secondary">Cancelar</a>
    </div>
</form>
</div></div>
<?php require __DIR__ . '/../../layouts/footer.php'; ?>
