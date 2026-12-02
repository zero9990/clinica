<?php
// Paginación reutilizable. Requiere $paginacion (de Paginador::consulta() o datosPaginacion()).
// Los enlaces (urlPagina) conservan la ruta y los filtros actuales; solo cambia "pagina".
if (empty($paginacion) || $paginacion['total'] === 0) {
    return;
}
$pagActual = $paginacion['pagina'];
$pagTotal = $paginacion['totalPaginas'];
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mt-3 gap-2">
    <small class="text-muted">
        Mostrando <?= (int) $paginacion['desde'] ?>–<?= (int) $paginacion['hasta'] ?> de <?= (int) $paginacion['total'] ?> registros
    </small>

    <?php if ($pagTotal > 1): ?>
        <nav aria-label="Paginación">
            <ul class="pagination pagination-sm mb-0">
                <li class="page-item <?= $pagActual <= 1 ? 'disabled' : '' ?>">
                    <a class="page-link" href="<?= e(urlPagina(1)) ?>" title="Primera">«</a>
                </li>
                <li class="page-item <?= $pagActual <= 1 ? 'disabled' : '' ?>">
                    <a class="page-link" href="<?= e(urlPagina($pagActual - 1)) ?>" title="Anterior">‹</a>
                </li>
                <?php if ($paginacion['inicio'] > 1): ?>
                    <li class="page-item disabled"><span class="page-link">…</span></li>
                <?php endif; ?>
                <?php for ($p = $paginacion['inicio']; $p <= $paginacion['fin']; $p++): ?>
                    <li class="page-item <?= $p === $pagActual ? 'active' : '' ?>">
                        <a class="page-link" href="<?= e(urlPagina($p)) ?>"><?= $p ?></a>
                    </li>
                <?php endfor; ?>
                <?php if ($paginacion['fin'] < $pagTotal): ?>
                    <li class="page-item disabled"><span class="page-link">…</span></li>
                <?php endif; ?>
                <li class="page-item <?= $pagActual >= $pagTotal ? 'disabled' : '' ?>">
                    <a class="page-link" href="<?= e(urlPagina($pagActual + 1)) ?>" title="Siguiente">›</a>
                </li>
                <li class="page-item <?= $pagActual >= $pagTotal ? 'disabled' : '' ?>">
                    <a class="page-link" href="<?= e(urlPagina($pagTotal)) ?>" title="Última">»</a>
                </li>
            </ul>
        </nav>
    <?php endif; ?>
</div>
