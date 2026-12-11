<footer class="site-footer no-print">
        <div class="footer-inner">
            <p class="footer-copy">
                &copy; <?= date('Y') ?> OSRCS &bull; All Rights Reserved.<br>Fiacre SHINGIRO INEZA</br>
            </p>
            <div class="footer-actions">
                <button type="button" id="theme-toggle-btn" class="nav-pill nav-outline" aria-pressed="false">
                    Dark Mode
                </button>
            </div>
        </div>
    </footer>
</div> <!-- End .page-wrapper -->

<script>
(function () {
    const STORAGE_KEY = 'rc_portal_theme';
    const btn = document.getElementById('theme-toggle-btn');

    function applyTheme(mode) {
        const isDark = mode === 'dark';
        document.body.classList.toggle('dark-mode', isDark);
        if (btn) {
            btn.textContent = isDark ? 'Default Theme' : 'Dark Mode';
            btn.setAttribute('aria-pressed', isDark ? 'true' : 'false');
        }
    }

    const savedTheme = localStorage.getItem(STORAGE_KEY) || 'default';
    applyTheme(savedTheme);

    if (btn) {
        btn.addEventListener('click', function () {
            const nextTheme = document.body.classList.contains('dark-mode') ? 'default' : 'dark';
            localStorage.setItem(STORAGE_KEY, nextTheme);
            applyTheme(nextTheme);
        });
    }
})();
</script>
</body>
</html>