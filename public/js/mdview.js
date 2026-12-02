// mdview – tiny progressive enhancements, no build step.

// Dark/light toggle (remembered per browser; falls back to the OS setting)
document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
    button.addEventListener('click', () => {
        const root = document.documentElement;
        const systemDark = matchMedia('(prefers-color-scheme: dark)').matches;
        const current = root.dataset.theme || (systemDark ? 'dark' : 'light');
        const next = current === 'dark' ? 'light' : 'dark';
        root.dataset.theme = next;
        try { localStorage.setItem('mdview-theme', next); } catch (e) { /* storage unavailable */ }
    });
});

// Open foldable callouts that contain the current #anchor
const target = location.hash && document.getElementById(decodeURIComponent(location.hash.slice(1)));
target?.closest('details')?.setAttribute('open', '');
