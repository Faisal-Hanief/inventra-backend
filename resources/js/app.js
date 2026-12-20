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

// Pilih barang untuk cetak label (halaman Data barang)
const semua = document.querySelector('[data-pilih-semua]');
const kotak = [...document.querySelectorAll('[data-pilih]')];
const tombolLabel = document.querySelector('[data-tombol-label]');
const info = document.querySelector('[data-jumlah-pilih]');

function perbaruiPilihan() {
    const n = kotak.filter((k) => k.checked).length;
    if (tombolLabel) tombolLabel.disabled = n === 0;
    if (info) {
        info.textContent = `${n} dipilih`;
        info.classList.toggle('hidden', n === 0);
    }
    if (semua) semua.checked = n > 0 && n === kotak.length;
}

semua?.addEventListener('change', () => {
    kotak.forEach((k) => (k.checked = semua.checked));
    perbaruiPilihan();
});
kotak.forEach((k) => k.addEventListener('change', perbaruiPilihan));
