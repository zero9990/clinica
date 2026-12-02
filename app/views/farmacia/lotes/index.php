<?php
require __DIR__ . '/../../layouts/header.php';
require __DIR__ . '/../../layouts/sidebar.php';
require __DIR__ . '/../_menu.php';

// Color del badge según el estado del lote
$colorEstado = ['DISPONIBLE' => 'success', 'AGOTADO' => 'secondary', 'VENCIDO' => 'danger', 'BLOQUEADO' => 'dark'];
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4><?= e($titulo) ?></h4>
    <a href="<?= e(url('farmacia-lote-crear')) ?>" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Nuevo lote</a>
</div>

<form method="GET" action="<?= e(url('farmacia-lotes')) ?>" class="row g-2 mb-3">
    <div class="col-md-5">
        <select name="medicamento" class="form-select">
            <option value="0">Todos los medicamentos</option>
            <?php foreach ($medicamentos as $m): ?>
                <option value="<?= (int) $m['id_medicamento'] ?>" <?= $idMedicamento === (int) $m['id_medicamento'] ? 'selected' : '' ?>>
                    <?= e($m['nombre_comercial'] . ' ' . $m['concentracion']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-auto">
        <button class="btn btn-outline-secondary">Filtrar</button>
        <a href="<?= e(url('farmacia-lotes')) ?>" class="btn btn-link">Limpiar</a>
    </div>
</form>

<div class="card"><div class="table-responsive">
    <table class="table table-hover mb-0 align-middle">
        <thead><tr>
            <th>Medicamento</th><th>Lote</th><th>Proveedor</th><th>Ingreso</th><th>Vencimiento</th>
            <th class="text-end">Stock / Inicial</th><th class="text-end">P. compra</th><th>Estado</th><th class="text-end">Acciones</th>
        </tr></thead>
        <tbody>
        <?php foreach ($lotes as $l): ?>
            <?php $porVencer = $l['stock_actual'] > 0 && $l['dias_restantes'] >= 0 && $l['dias_restantes'] <= $diasAlerta; ?>
            <tr class="<?= $porVencer ? 'table-warning' : '' ?>">
                <td><?= e($l['nombre_comercial'] . ' ' . $l['concentracion']) ?></td>
                <td><?= e($l['numero_lote']) ?></td>
                <td><?= e($l['proveedor']) ?></td>
                <td><?= e($l['fecha_ingreso']) ?></td>
                <td>
                    <?= e($l['fecha_vencimiento']) ?>
                    <?php if ($porVencer): ?><br><small class="text-danger">Vence en <?= (int) $l['dias_restantes'] ?> días</small><?php endif; ?>
                </td>
                <td class="text-end"><?= (int) $l['stock_actual'] ?> / <?= (int) $l['cantidad_inicial'] ?></td>
                <td class="text-end"><?= number_format((float) $l['precio_compra'], 2) ?></td>
                <td><span class="badge bg-<?= $colorEstado[$l['estado']] ?? 'secondary' ?>"><?= e($l['estado']) ?></span></td>
                <td class="text-end">
                    <a href="<?= e(url('farmacia-lote-editar&id=' . ((int) $l['id_lote']))) ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                    <?php $bloqueado = $l['estado'] === 'BLOQUEADO'; ?>
                    <?= botonPost('farmacia-lote-bloquear', ['id' => (int) $l['id_lote'], 'bloquear' => $bloqueado ? 0 : 1],
                        '<i class="bi bi-' . ($bloqueado ? 'unlock' : 'lock') . '"></i>',
                        ['clase' => 'btn btn-sm btn-outline-' . ($bloqueado ? 'success' : 'dark'),
                         'titulo' => $bloqueado ? 'Liberar' : 'Bloquear',
                         'confirmar' => '¿' . ($bloqueado ? 'Liberar' : 'Bloquear') . ' este lote?']) ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$lotes): ?>
            <tr><td colspan="9" class="text-center text-muted">No hay lotes.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div></div>
<?php require __DIR__ . '/../../layouts/paginacion.php'; ?>
<?php require __DIR__ . '/../../layouts/footer.php'; ?>
