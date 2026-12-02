<?php global $clinica; ?>
</main>
</div>
<footer class="pie">
    <?= e($clinica['nombre_clinica'] ?? 'Clínica') ?> &copy; <?= date('Y') ?>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(asset('js/dashboard.js')) ?>"></script>
</body>
</html>