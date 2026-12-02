<?php
require __DIR__ . '/../layouts/header.php';
require __DIR__ . '/../layouts/sidebar.php';
require __DIR__ . '/_menu.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4><?= e($titulo) ?></h4>
    <a href="<?= e(url('facturacion-emitir')) ?>" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Emitir</a>
</div>

<form method="GET" action="<?= e(url('facturacion')) ?>" class="row g-2 mb-3">
    <div class="col-md-2">
        <input type="date" name="desde" class="form-control" value="<?= e($desde) ?>" title="Desde">
    </div>
    <div class="col-md-2">
        <input type="date" name="hasta" class="form-control" value="<?= e($hasta) ?>" title="Hasta">
    </div>
    <div class="col-md-4">
        <input type="text" name="busqueda" class="form-control" placeholder="Paciente, documento, RUC o número" value="<?= e($busqueda) ?>">
    </div>
    <div class="col-md-2">
        <select name="estado" class="form-select">
            <option value="">Todos</option>
            <option value="EMITIDO" <?= $estado === 'EMITIDO' ? 'selected' : '' ?>>Emitidos</option>
            <option value="ANULADO" <?= $estado === 'ANULADO' ? 'selected' : '' ?>>Anulados</option>
        </select>
    </div>
    <div class="col-auto">
        <button class="btn btn-outline-secondary">Filtrar</button>
        <a href="<?= e(url('facturacion')) ?>" class="btn btn-link">Hoy</a>
    </div>
</form>

<div class="card"><div class="table-responsive">
    <table class="table table-hover mb-0 align-middle">
        <thead><tr>
            <th>Fecha</th><th>Comprobante</th><th>Cliente</th><th>Método</th>
            <th class="text-end">Total</th><th>Estado</th><th class="text-end">Acciones</th>
        </tr></thead>
        <tbody>
        <?php foreach ($comprobantes as $c): ?>
            <?php $anulado = $c['estado'] === 'ANULADO'; ?>
            <tr class="<?= $anulado ? 'text-muted' : '' ?>">
                <td><?= e(substr($c['fecha_emision'], 0, 16)) ?></td>
                <td><?= e($c['tipo']) ?><br><strong><?= e(Comprobante::numeroCompleto($c['serie'], (int) $c['numero'])) ?></strong></td>
                <td>
                    <?= e($c['razon_social_cliente'] ?: $c['paciente']) ?>
                    <br><small class="text-muted"><?= e($c['numero_documento']) ?></small>
                </td>
                <td><?= e($c['metodo']) ?></td>
                <td class="text-end <?= $anulado ? 'text-decoration-line-through' : '' ?>"><?= number_format((float) $c['total'], 2) ?></td>
                <td><span class="badge bg-<?= $anulado ? 'secondary' : 'success' ?>"><?= e($c['estado']) ?></span></td>
                <td class="text-end">
                    <a href="<?= e(url('facturacion-ver&id=' . ((int) $c['id_comprobante']))) ?>" class="btn btn-sm btn-outline-primary" title="Ver / imprimir">
                        <i class="bi bi-printer"></i>
                    </a>
                    <?php if (!$anulado): ?>
                        <?= botonPost('facturacion-anular', ['id' => (int) $c['id_comprobante']], '<i class="bi bi-x-circle"></i>',
                            ['clase' => 'btn btn-sm btn-outline-danger', 'titulo' => 'Anular', 'confirmar' => '¿Anular este comprobante? No se podrá revertir.']) ?>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$comprobantes): ?>
            <tr><td colspan="7" class="text-center text-muted">No hay comprobantes con esos filtros.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div></div>
<?php require __DIR__ . '/../layouts/paginacion.php'; ?>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
