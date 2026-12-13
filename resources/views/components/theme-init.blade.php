<script>
    (function () {
        var storageKey = 'seduh-theme';
        function resolveTheme() {
            try {
                var saved = localStorage.getItem(storageKey);
                if (saved === 'dark' || saved === 'light') {
                    return saved;
                }
            } catch (e) {}
            return window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
        }
        function applyTheme(mode, persist) {
            var isDark = mode === 'dark';
            var root = document.documentElement;
            root.classList.toggle('dark', isDark);
            root.style.colorScheme = isDark ? 'dark' : 'light';
            if (persist) {
                try {
                    localStorage.setItem(storageKey, isDark ? 'dark' : 'light');
                } catch (e) {}
            }
            window.dispatchEvent(new CustomEvent('seduh-theme-changed', {
                detail: { theme: isDark ? 'dark' : 'light', dark: isDark }
            }));
        }
        window.seduhSetTheme = function (mode) {
            applyTheme(mode === 'dark' ? 'dark' : 'light', true);
        };
        window.seduhToggleTheme = function () {
            var next = document.documentElement.classList.contains('dark') ? 'light' : 'dark';
            applyTheme(next, true);
        };

        // Temporarily disabled Dark Mode auto-apply while theme switcher button is hidden (see Obsidian: Tools/Theme, Errors & SEO.md).
        // To re-enable Dark/Light Mode: replace the line below with `applyTheme(resolveTheme(), false);`
        // and uncomment the `livewire:navigated` listener below.
        applyTheme('light', false);
        /*
        applyTheme(resolveTheme(), false);
        document.addEventListener('livewire:navigated', function () {
            applyTheme(resolveTheme(), false);
        });
        */
    })();
</script>
