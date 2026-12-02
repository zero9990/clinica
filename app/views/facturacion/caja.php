<?php
require __DIR__ . '/../layouts/header.php';
require __DIR__ . '/../layouts/sidebar.php';
require __DIR__ . '/_menu.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4><?= e($titulo) ?></h4>
    <button type="button" class="btn btn-outline-secondary" onclick="window.print()"><i class="bi bi-printer"></i> Imprimir</button>
</div>

<form method="GET" action="<?= e(url('facturacion-caja')) ?>" class="row g-2 mb-3">
    <div class="col-md-3">
        <input type="date" name="fecha" class="form-control" value="<?= e($fecha) ?>">
    </div>
    <div class="col-auto">
        <button class="btn btn-outline-secondary">Ver</button>
        <a href="<?= e(url('facturacion-caja')) ?>" class="btn btn-link">Hoy</a>
    </div>
</form>

<div class="row g-3 mb-3">
    <div class="col-md-4">
        <div class="card"><div class="card-body">
            <div class="text-muted small">Total cobrado</div>
            <div class="fs-3 fw-bold"><?= e(dinero($totalDia)) ?></div>
            <div class="small"><?= (int) array_sum(array_column($porMetodo, 'cantidad')) ?> comprobantes emitidos</div>
        </div></div>
    </div>
    <div class="col-md-4">
        <div class="card"><div class="card-body">
            <div class="text-muted small">Anulados</div>
            <div class="fs-3 fw-bold text-secondary"><?= e(dinero($anulados['total'])) ?></div>
            <div class="small"><?= (int) $anulados['cantidad'] ?> comprobantes (no suman a caja)</div>
        </div></div>
    </div>
</div>

<div class="row g-3">
    <div class="col-md-6">
        <div class="card"><div class="card-body">
            <h6 class="card-title">Por método de pago</h6>
            <table class="table table-sm mb-0">
                <thead><tr><th>Método</th><th class="text-end">Cant.</th><th class="text-end">Total</th></tr></thead>
                <tbody>
                <?php foreach ($porMetodo as $m): ?>
                    <tr>
                        <td><?= e($m['metodo']) ?></td>
                        <td class="text-end"><?= (int) $m['cantidad'] ?></td>
                        <td class="text-end"><?= number_format((float) $m['total'], 2) ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$porMetodo): ?>
                    <tr><td colspan="3" class="text-muted">Sin movimientos.</td></tr>
                <?php endif; ?>
                </tbody>
                <tfoot><tr class="fw-bold"><td>Total</td><td></td><td class="text-end"><?= number_format((float) $totalDia, 2) ?></td></tr></tfoot>
            </table>
        </div></div>
    </div>
    <div class="col-md-6">
        <div class="card"><div class="card-body">
            <h6 class="card-title">Por tipo de comprobante</h6>
            <table class="table table-sm mb-0">
                <thead><tr><th>Tipo</th><th class="text-end">Cant.</th><th class="text-end">Base</th><th class="text-end">IGV</th><th class="text-end">Total</th></tr></thead>
                <tbody>
                <?php foreach ($porTipo as $t): ?>
                    <tr>
                        <td><?= e($t['tipo']) ?></td>
                        <td class="text-end"><?= (int) $t['cantidad'] ?></td>
                        <td class="text-end"><?= number_format((float) $t['subtotal'], 2) ?></td>
                        <td class="text-end"><?= number_format((float) $t['igv'], 2) ?></td>
                        <td class="text-end"><?= number_format((float) $t['total'], 2) ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$porTipo): ?>
                    <tr><td colspan="5" class="text-muted">Sin movimientos.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div></div>
    </div>
</div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
