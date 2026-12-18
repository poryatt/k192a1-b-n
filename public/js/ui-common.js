document.addEventListener('DOMContentLoaded', function () {
    var themeToggle = document.getElementById('themeToggle');
    if (themeToggle) {
        var syncThemeToggle = function () {
            var dark = document.documentElement.dataset.theme === 'dark';
            themeToggle.setAttribute('aria-pressed', dark ? 'true' : 'false');
            var label = dark ? 'حالت روشن' : 'حالت تاریک';
            themeToggle.setAttribute('aria-label', label);
            themeToggle.title = label;
        };
        syncThemeToggle();
        themeToggle.addEventListener('click', function () {
            document.documentElement.classList.add('theme-switch');
            if (document.documentElement.dataset.theme === 'dark') {
                delete document.documentElement.dataset.theme;
            } else {
                document.documentElement.dataset.theme = 'dark';
            }
            try {
                localStorage.setItem('kabin-theme', document.documentElement.dataset.theme === 'dark' ? 'dark' : 'light');
            } catch (e) {}
            syncThemeToggle();
            window.setTimeout(function () {
                document.documentElement.classList.remove('theme-switch');
            }, 380);
        });
    }

    var invalid = document.querySelector('[aria-invalid="true"]');
    if (invalid) {
        invalid.focus({ preventScroll: true });
        if (invalid.scrollIntoView) {
            invalid.scrollIntoView({ block: 'center', behavior: 'instant' });
        }
    }

    document.addEventListener('submit', function (event) {
        var button = event.target.querySelector('[data-busy-label]');
        if (!button || button.dataset.busy === '1') return;
        button.dataset.busy = '1';
        button.setAttribute('aria-busy', 'true');
        button.style.pointerEvents = 'none';
        button.style.minInlineSize = button.offsetWidth + 'px';
        button.textContent = button.dataset.busyLabel;
        button.insertAdjacentHTML('afterbegin', '<span class="spinner" aria-hidden="true"></span>');
    });
});
