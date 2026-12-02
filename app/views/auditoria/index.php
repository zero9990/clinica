<?php
require __DIR__ . '/../layouts/header.php';
require __DIR__ . '/../layouts/sidebar.php';

// Color del badge por acción
$colorAccion = [
    'crear' => 'success', 'editar' => 'primary', 'estado' => 'info', 'anular' => 'warning',
    'eliminar' => 'danger', 'login' => 'secondary', 'bloqueo' => 'dark',
];
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4><?= e($titulo) ?></h4>
    <span class="text-muted small"><?= (int) $total ?> registro<?= $total === 1 ? '' : 's' ?></span>
</div>

<form method="GET" action="<?= e(url('auditoria')) ?>" class="row g-2 mb-3">
    <div class="col-md-3">
        <select name="usuario" class="form-select">
            <option value="0">Todos los usuarios</option>
            <?php foreach ($usuarios as $u): ?>
                <option value="<?= (int) $u['id_usuario'] ?>" <?= $filtros['usuario'] === (int) $u['id_usuario'] ? 'selected' : '' ?>>
                    <?= e($u['username'] . ' - ' . $u['nombres'] . ' ' . $u['apellidos']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-2">
        <select name="modulo" class="form-select">
            <option value="">Todos los módulos</option>
            <?php foreach ($modulos as $m): ?>
                <option value="<?= e($m) ?>" <?= $filtros['modulo'] === $m ? 'selected' : '' ?>><?= e($m) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-2">
        <select name="accion" class="form-select">
            <option value="">Todas las acciones</option>
            <?php foreach ($acciones as $a): ?>
                <option value="<?= e($a) ?>" <?= $filtros['accion'] === $a ? 'selected' : '' ?>><?= e($a) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-2">
        <input type="date" name="desde" class="form-control" value="<?= e($filtros['desde']) ?>" title="Desde">
    </div>
    <div class="col-md-2">
        <input type="date" name="hasta" class="form-control" value="<?= e($filtros['hasta']) ?>" title="Hasta">
    </div>
    <div class="col-auto">
        <button class="btn btn-outline-secondary">Filtrar</button>
        <a href="<?= e(url('auditoria')) ?>" class="btn btn-link">Limpiar</a>
    </div>
</form>

<div class="card"><div class="table-responsive">
    <table class="table table-hover table-sm mb-0 align-middle">
        <thead><tr>
            <th>Fecha</th><th>Usuario</th><th>Acción</th><th>Módulo</th><th class="text-end">ID</th><th>Detalle</th><th>IP</th>
        </tr></thead>
        <tbody>
        <?php foreach ($registros as $r): ?>
            <tr>
                <td class="text-nowrap"><?= e($r['fecha']) ?></td>
                <td><?= $r['username'] ? e($r['username']) . '<br><small class="text-muted">' . e($r['usuario']) . '</small>' : '<span class="text-muted">—</span>' ?></td>
                <td><span class="badge bg-<?= e($colorAccion[$r['accion']] ?? 'secondary') ?>"><?= e($r['accion']) ?></span></td>
                <td><?= e($r['modulo']) ?></td>
                <td class="text-end"><?= $r['id_registro'] !== null ? (int) $r['id_registro'] : '' ?></td>
                <td style="max-width:420px">
                    <?php if ($r['detalle'] !== null && mb_strlen($r['detalle']) > 80): ?>
                        <details>
                            <summary class="small"><?= e(mb_substr($r['detalle'], 0, 80)) ?>…</summary>
                            <pre class="small mb-0 text-wrap"><?= e($r['detalle']) ?></pre>
                        </details>
                    <?php else: ?>
                        <small><?= e($r['detalle'] ?? '') ?></small>
                    <?php endif; ?>
                </td>
                <td class="small text-muted"><?= e($r['ip']) ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$registros): ?>
            <tr><td colspan="7" class="text-center text-muted">No hay registros con esos filtros.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div></div>

<?php require __DIR__ . '/../layouts/paginacion.php'; ?>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
