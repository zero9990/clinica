<?php
// Membrete de documentos (comprobantes, recetas...) con los datos de Configuración.
// Opcional: $membreteCaja = HTML del recuadro de la derecha (ej. tipo y número del documento)
?>
<div class="row mb-4">
    <div class="col-8">
        <?php if (ajuste('logo')): ?>
            <img src="<?= e(asset('images/logos/' . ajuste('logo'))) ?>" alt="Logo" style="max-height:60px" class="mb-2"><br>
        <?php endif; ?>
        <strong class="fs-5"><?= e(ajuste('nombre_clinica', '')) ?></strong><br>
        <small>
            <?= ajuste('ruc') && empty($membreteCaja) ? 'RUC ' . e(ajuste('ruc')) . '<br>' : '' ?>
            <?= ajuste('direccion') ? e(ajuste('direccion')) . '<br>' : '' ?>
            <?= ajuste('telefono') ? 'Tel. ' . e(ajuste('telefono')) : '' ?>
            <?= ajuste('email') ? ' · ' . e(ajuste('email')) : '' ?>
        </small>
    </div>
    <?php if (!empty($membreteCaja)): ?>
        <div class="col-4">
            <div class="caja-numero">
                <?= ajuste('ruc') ? '<div>RUC ' . e(ajuste('ruc')) . '</div>' : '' ?>
                <?= $membreteCaja ?>
            </div>
        </div>
    <?php endif; ?>
</div>
