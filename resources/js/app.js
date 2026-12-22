import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.start();

const root = document.documentElement;
const storedTheme = localStorage.getItem('wp-theme');

if (storedTheme === 'dark' || (! storedTheme && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
    root.classList.add('dark');
}

window.toggleTheme = () => {
    const isDark = root.classList.toggle('dark');
    localStorage.setItem('wp-theme', isDark ? 'dark' : 'light');
};

window.toggleDirection = () => {
    const next = root.getAttribute('dir') === 'rtl' ? 'ltr' : 'rtl';
    root.setAttribute('dir', next);
    localStorage.setItem('wp-dir', next);
};

if (localStorage.getItem('wp-dir') === 'rtl') {
    root.setAttribute('dir', 'rtl');
}
