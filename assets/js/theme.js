const root = document.documentElement;
const toggleBtn = document.getElementById('theme-toggle');

// Admin's global defaults (printed by includes/site-appearance.php).
// They are only used when the visitor has no personal preference in localStorage.
const siteDefaults = window.SOUND_DEFAULTS ?? {};

const theme = localStorage.getItem("theme") ?? siteDefaults.theme ?? "dark";
const accent = localStorage.getItem("accent") ?? siteDefaults.accent ?? "violet";

root.setAttribute('data-theme', theme);
root.setAttribute('data-accent', accent);

// The button may not exist on every page, so check before using it.
if (toggleBtn) {
    toggleBtn.addEventListener('click', () => {
        let currentTheme  = root.getAttribute('data-theme');
        let newTheme = currentTheme === 'dark' ? 'light' : 'dark';
        root.setAttribute('data-theme' , newTheme);
        localStorage.setItem('theme', newTheme)
        console.log(newTheme)
    }) // will let it free once button is in place
}
