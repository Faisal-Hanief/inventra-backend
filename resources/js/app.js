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

// Penyesuaian stok: tampilkan stok sistem & selisih secara langsung
const pilihBarang = document.querySelector('[data-pilih-barang]');
const isianFisik = document.querySelector('[data-stok-fisik]');

function angkaId(n) {
    return n.toLocaleString('id-ID', { maximumFractionDigits: 2 });
}

function perbaruiSelisih() {
    const opsi = pilihBarang?.selectedOptions[0];
    const elSistem = document.querySelector('[data-stok-sistem]');
    const elSelisih = document.querySelector('[data-selisih]');
    if (!opsi || !opsi.value) {
        elSistem.textContent = '-';
        elSelisih.textContent = '-';
        return;
    }
    const sistem = parseFloat(opsi.dataset.stok);
    elSistem.textContent = `${angkaId(sistem)} ${opsi.dataset.satuan}`;
    if (isianFisik.value === '') {
        elSelisih.textContent = '-';
        elSelisih.className = 'mt-0.5 text-lg font-bold';
        return;
    }
    const selisih = Math.round((parseFloat(isianFisik.value) - sistem) * 100) / 100;
    elSelisih.textContent = `${selisih > 0 ? '+' : ''}${angkaId(selisih)}`;
    elSelisih.className = `mt-0.5 text-lg font-bold ${selisih > 0 ? 'text-aman' : selisih < 0 ? 'text-habis' : 'text-redup'}`;
}

if (pilihBarang && isianFisik) {
    pilihBarang.addEventListener('change', perbaruiSelisih);
    isianFisik.addEventListener('input', perbaruiSelisih);
    perbaruiSelisih();
}

// Tutup panel notifikasi saat klik di luar
document.addEventListener('click', (e) => {
    document.querySelectorAll('[data-lonceng][open]').forEach((el) => {
        if (!el.contains(e.target)) el.removeAttribute('open');
    });
});
