</main>

<footer class="pie-salud py-3 mt-auto">
    <div class="container d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span><i class="bi bi-heart-pulse"></i> <?= e(APP_NAME) ?> · Área de salud</span>
        <span><i class="bi bi-shield-check"></i> Información de consulta sobre vacunas</span>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Pide confirmación antes de enviar formularios marcados con data-confirm (eliminar)
    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (ev) {
            if (!confirm(form.dataset.confirm)) {
                ev.preventDefault();
            }
        });
    });

    // Cierra automáticamente los avisos marcados con data-autocerrar (milisegundos)
    document.querySelectorAll('.alert[data-autocerrar]').forEach(function (alerta) {
        setTimeout(function () {
            bootstrap.Alert.getOrCreateInstance(alerta).close();
        }, parseInt(alerta.dataset.autocerrar, 10) || 4000);
    });
</script>
</body>
</html>
