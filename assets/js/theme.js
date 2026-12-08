const root = document.documentElement;
const toggleBtn = document.getElementById('theme-toggle');
const theme = localStorage.getItem("theme") ?? "dark";
const accent = localStorage.getItem("accent") ?? "violet";

root.setAttribute('data-theme', theme);
root.setAttribute('data-accent', accent);

toggleBtn.addEventListener('click', () => {
    let currentTheme  = root.getAttribute('data-theme');
    let newTheme = currentTheme === 'dark' ? 'light' : 'dark';
    root.setAttribute('data-theme' , newTheme);
    localStorage.setItem('theme', newTheme)
    console.log(newTheme)
}) // will let it free once button is in place