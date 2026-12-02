<?php
require __DIR__ . '/../../layouts/header.php';
require __DIR__ . '/../../layouts/sidebar.php';
require __DIR__ . '/../_menu.php';
?>
<h4 class="mb-3"><?= e($titulo) ?></h4>

<div class="card"><div class="card-body">
<form method="POST" action="<?= e(url(($tipo ? 'facturacion-tipo-actualizar' : 'facturacion-tipo-guardar'))) ?>" class="row g-3">
    <?= campoCsrf() ?>
    <?php if ($tipo): ?>
        <input type="hidden" name="id_tipo_comprobante" value="<?= (int) $tipo['id_tipo_comprobante'] ?>">
    <?php endif; ?>

    <div class="col-md-2">
        <label class="form-label">Código SUNAT *</label>
        <input type="text" name="codigo_sunat" class="form-control" required maxlength="2" pattern="\d{2}" placeholder="03" value="<?= e($tipo['codigo_sunat'] ?? '') ?>">
    </div>
    <div class="col-md-6">
        <label class="form-label">Nombre *</label>
        <input type="text" name="nombre" class="form-control" required maxlength="40" value="<?= e($tipo['nombre'] ?? '') ?>">
    </div>
    <div class="col-md-4">
        <label class="form-label">Prefijo de serie * <small class="text-muted">(1 letra → serie X<?= e(Comprobante::SERIE_NUMERO) ?>; factura y boleta usan la serie de Configuración)</small></label>
        <input type="text" name="serie_prefijo" class="form-control text-uppercase" required maxlength="1" pattern="[A-Za-z]" value="<?= e($tipo['serie_prefijo'] ?? '') ?>">
    </div>
    <div class="col-12">
        <div class="form-check">
            <input type="checkbox" name="estado" id="estado" class="form-check-input" <?= (!$tipo || $tipo['estado']) ? 'checked' : '' ?>>
            <label for="estado" class="form-check-label">Activo</label>
        </div>
    </div>
    <div class="col-12">
        <button class="btn btn-primary">Guardar</button>
        <a href="<?= e(url('facturacion-tipos')) ?>" class="btn btn-secondary">Cancelar</a>
    </div>
</form>
</div></div>
<?php require __DIR__ . '/../../layouts/footer.php'; ?>
