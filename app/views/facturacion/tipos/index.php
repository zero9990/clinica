<?php
require __DIR__ . '/../../layouts/header.php';
require __DIR__ . '/../../layouts/sidebar.php';
require __DIR__ . '/../_menu.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4><?= e($titulo) ?></h4>
    <a href="<?= e(url('facturacion-tipo-crear')) ?>" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Nuevo</a>
</div>

<div class="card"><div class="table-responsive">
    <table class="table table-hover mb-0 align-middle">
        <thead><tr>
            <th>Código SUNAT</th><th>Nombre</th><th>Serie</th><th>Estado</th><th class="text-end">Acciones</th>
        </tr></thead>
        <tbody>
        <?php foreach ($tipos as $t): ?>
            <tr>
                <td><?= e($t['codigo_sunat']) ?></td>
                <td><?= e($t['nombre']) ?></td>
                <td><?= e(Comprobante::serieDe($t)) ?></td>
                <td><span class="badge bg-<?= $t['estado'] ? 'success' : 'secondary' ?>"><?= $t['estado'] ? 'Activo' : 'Inactivo' ?></span></td>
                <td class="text-end">
                    <a href="<?= e(url('facturacion-tipo-editar&id=' . ((int) $t['id_tipo_comprobante']))) ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                    <?= botonPost('facturacion-tipo-estado', ['id' => (int) $t['id_tipo_comprobante'], 'estado' => $t['estado'] ? 0 : 1],
                        '<i class="bi bi-' . ($t['estado'] ? 'x-circle' : 'check-circle') . '"></i>',
                        ['clase' => 'btn btn-sm btn-outline-' . ($t['estado'] ? 'danger' : 'success'), 'confirmar' => '¿Cambiar el estado de este tipo de comprobante?']) ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$tipos): ?>
            <tr><td colspan="5" class="text-center text-muted">No hay tipos de comprobante.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div></div>
<small class="text-muted">
    El código <?= e(Comprobante::CODIGO_FACTURA) ?> se trata como factura (exige RUC y razón social).
    Las series de factura (<?= e(Comprobante::CODIGO_FACTURA) ?>) y boleta (<?= e(Comprobante::CODIGO_BOLETA) ?>) se cambian en Configuración;
    los demás tipos usan prefijo + <?= e(Comprobante::SERIE_NUMERO) ?>.
</small>
<?php require __DIR__ . '/../../layouts/paginacion.php'; ?>
<?php require __DIR__ . '/../../layouts/footer.php'; ?>
