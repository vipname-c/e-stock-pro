</main>
<footer class="footer">E-Stock Pro &copy; <?= date('Y') ?> - Mini-projet Développement Web 2</footer>
<script>
// Thème C « Bordeaux & Crème » : bascule clair/sombre (présentation uniquement).
(function () {
    function currentTheme() {
        return document.documentElement.getAttribute('data-theme') || 'light';
    }
    function refreshToggleLabels() {
        var dark = currentTheme() === 'dark';
        document.querySelectorAll('[data-theme-toggle]').forEach(function (button) {
            button.setAttribute('aria-label', dark ? 'Basculer le mode clair' : 'Basculer le mode sombre');
            var label = button.querySelector('[data-theme-label]');
            if (label) { label.textContent = dark ? 'Mode clair' : 'Mode sombre'; }
        });
    }
    document.querySelectorAll('[data-theme-toggle]').forEach(function (button) {
        button.addEventListener('click', function () {
            var next = currentTheme() === 'dark' ? 'light' : 'dark';
            document.documentElement.setAttribute('data-theme', next);
            try { localStorage.setItem('estock-theme-c', next); } catch (e) {}
            refreshToggleLabels();
        });
    });
    refreshToggleLabels();
})();
</script>
</body>
</html>
