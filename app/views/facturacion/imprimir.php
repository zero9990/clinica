<?php
// Vista imprimible del comprobante (sin menú ni barra superior)
$anulado = $comprobante['estado'] === 'ANULADO';
$botones = '<a href="' . e(url('facturacion')) . '" class="btn btn-secondary ms-1">Volver</a>'
         . ($anulado ? '' : '<a href="' . e(url('facturacion-emitir')) . '" class="btn btn-outline-primary ms-1">Emitir otro</a>');
$membreteCaja = '<div class="fw-bold text-uppercase">' . e($comprobante['tipo']) . '</div><div class="fw-bold">' . e($numero) . '</div>';

require __DIR__ . '/../layouts/impresion_inicio.php';
?>
    <?php if ($anulado): ?><div class="sello">ANULADO</div><?php endif; ?>

    <?php require __DIR__ . '/../layouts/membrete.php'; ?>

    <table class="table table-sm table-borderless mb-3">
        <tr>
            <td style="width:25%"><strong>Fecha de emisión:</strong></td>
            <td><?= e($comprobante['fecha_emision']) ?></td>
        </tr>
        <?php if ($comprobante['ruc_cliente']): ?>
            <tr><td><strong>Cliente:</strong></td><td><?= e($comprobante['razon_social_cliente']) ?></td></tr>
            <tr><td><strong>RUC:</strong></td><td><?= e($comprobante['ruc_cliente']) ?></td></tr>
            <tr><td><strong>Paciente:</strong></td><td><?= e($comprobante['paciente']) ?></td></tr>
        <?php else: ?>
            <tr><td><strong>Cliente:</strong></td><td><?= e($comprobante['paciente']) ?></td></tr>
            <tr><td><strong><?= e($comprobante['tipo_documento']) ?>:</strong></td><td><?= e($comprobante['numero_documento']) ?></td></tr>
        <?php endif; ?>
        <tr>
            <td><strong>Forma de pago:</strong></td>
            <td><?= e($comprobante['metodo']) ?><?= $comprobante['referencia_pago'] ? ' (Ref. ' . e($comprobante['referencia_pago']) . ')' : '' ?></td>
        </tr>
    </table>

    <table class="table table-sm table-bordered">
        <thead class="table-light"><tr>
            <th class="text-end" style="width:10%">Cant.</th><th>Descripción</th>
            <th class="text-end" style="width:14%">P. unit.</th><th class="text-end" style="width:12%">Desc.</th><th class="text-end" style="width:14%">Importe</th>
        </tr></thead>
        <tbody>
        <?php foreach ($detalle as $d): ?>
            <tr>
                <td class="text-end"><?= e(rtrim(rtrim($d['cantidad'], '0'), '.')) ?></td>
                <td><?= e($d['descripcion']) ?></td>
                <td class="text-end"><?= number_format((float) $d['precio_unitario'], 2) ?></td>
                <td class="text-end"><?= number_format((float) $d['descuento'], 2) ?></td>
                <td class="text-end"><?= number_format((float) $d['subtotal'], 2) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <div class="row justify-content-end">
        <div class="col-6">
            <table class="table table-sm">
                <tr><td>Op. gravada</td><td class="text-end"><?= e(dinero($comprobante['subtotal'])) ?></td></tr>
                <tr><td>IGV (<?= e($tasaIgv) ?>%)</td><td class="text-end"><?= e(dinero($comprobante['igv'])) ?></td></tr>
                <?php if ((float) $comprobante['descuento'] > 0): ?>
                    <tr><td>Descuentos</td><td class="text-end"><?= e(dinero($comprobante['descuento'])) ?></td></tr>
                <?php endif; ?>
                <tr class="fw-bold fs-5"><td>Total</td><td class="text-end"><?= e(dinero($comprobante['total'])) ?></td></tr>
            </table>
        </div>
    </div>

    <p class="small text-muted mb-0">Atendido por: <?= e($comprobante['usuario']) ?></p>
<?php require __DIR__ . '/../layouts/impresion_fin.php'; ?>
