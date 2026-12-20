// Buka/tutup menu samping di layar kecil
const menu = document.getElementById('menu-samping');
const latar = document.getElementById('latar-menu');

function aturMenu(buka) {
    if (!menu) return;
    menu.classList.toggle('-translate-x-full', !buka);
    latar?.classList.toggle('hidden', !buka);
}

document.querySelectorAll('[data-buka-menu]').forEach((el) => el.addEventListener('click', () => aturMenu(true)));
document.querySelectorAll('[data-tutup-menu]').forEach((el) => el.addEventListener('click', () => aturMenu(false)));
