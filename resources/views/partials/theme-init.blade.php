<script>
    (function () {
        var stored = null;
        try {
            stored = localStorage.getItem('simMode');
        } catch (error) {
            /* Storage may be unavailable; fall back to the system preference. */
        }
        var mode = stored === 'dark' || stored === 'light'
            ? stored
            : (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
        document.documentElement.dataset.simMode = mode;
    })();
</script>
