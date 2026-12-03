document.addEventListener('click', (event) => {
    const menu = event.target.closest('.hijauku-mobile-nav');
    if (menu && event.target.closest('nav a')) {
        menu.open = false;
    }
});

document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') return;
    const menu = document.querySelector('.hijauku-mobile-nav[open]');
    if (menu) {
        menu.open = false;
        menu.querySelector('summary')?.focus();
    }
});
