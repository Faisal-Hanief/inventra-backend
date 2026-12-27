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
const tombolLabel = document.querySelector('[data-tombol-label]');
const info = document.querySelector('[data-jumlah-pilih]');
const kotakPilih = () => [...document.querySelectorAll('[data-pilih]')];

function perbaruiPilihan() {
    const kotak = kotakPilih();
    const n = kotak.filter((k) => k.checked).length;
    if (tombolLabel) tombolLabel.disabled = n === 0;
    if (info) {
        info.textContent = `${n} dipilih`;
        info.classList.toggle('hidden', n === 0);
    }
    if (semua) semua.checked = n > 0 && n === kotak.length;
}

// Dipanggil lagi setelah tabel diisi ulang oleh pencarian langsung
function hubungkanPilihan() {
    kotakPilih().forEach((k) => k.addEventListener('change', perbaruiPilihan));
    perbaruiPilihan();
}

semua?.addEventListener('change', () => {
    kotakPilih().forEach((k) => (k.checked = semua.checked));
    perbaruiPilihan();
});
hubungkanPilihan();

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

// Satuan selain kg wajib angka bulat: atur langkah isian sesuai satuan yang dipilih
function aturLangkah(isian, opsi) {
    isian.step = opsi?.dataset.desimal === '0' ? '1' : '0.01';
}

const pilihSatuan = document.querySelector('[data-satuan-stok]');
if (pilihSatuan) {
    const perbarui = () => document.querySelectorAll('[data-angka-stok]')
        .forEach((el) => aturLangkah(el, pilihSatuan.selectedOptions[0]));
    pilihSatuan.addEventListener('change', perbarui);
    perbarui();
}

if (pilihBarang && isianFisik) {
    pilihBarang.addEventListener('change', () => aturLangkah(isianFisik, pilihBarang.selectedOptions[0]));
    aturLangkah(isianFisik, pilihBarang.selectedOptions[0]);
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

// ===== Data barang: pencarian langsung (Fetch API + debounce 400 ms + AbortController) =====
const kotakCari = document.querySelector('[data-cari-langsung]');
const badanTabel = document.querySelector('[data-baris-barang]');

if (kotakCari && badanTabel) {
    const infoCari = document.querySelector('[data-info-cari]');
    const paginasi = document.querySelector('[data-paginasi]');
    const formCari = kotakCari.form;
    const isiAwal = badanTabel.innerHTML;
    const teksAwal = infoCari?.textContent;
    let jeda;
    let permintaan;

    const aman = (t) => String(t ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);
    const angka = (n) => Number(n).toLocaleString('id-ID', { maximumFractionDigits: 2 });
    const rupiah = (n) => 'Rp' + Number(n).toLocaleString('id-ID', { maximumFractionDigits: 0 });
    const warna = {
        aman: 'bg-aman-bg text-aman',
        menipis: 'bg-menipis-bg text-menipis',
        habis: 'bg-habis-bg text-habis',
        nonaktif: 'bg-slate-100 text-redup',
    };

    const baris = (b) => `
        <tr class="hover:bg-slate-50/60">
            <td class="py-3 pl-5"><input type="checkbox" name="id[]" value="${b.id}" class="size-4 accent-biru" data-pilih aria-label="Pilih ${aman(b.nama)}"></td>
            <td class="px-3 py-3"><a href="${b.url_detail}" class="font-semibold hover:text-biru">${aman(b.nama)}</a>
                <p class="text-xs text-redup">${aman(b.merek || 'Tanpa merek')}</p></td>
            <td class="px-3 py-3 font-mono text-xs">${aman(b.kode)}</td>
            <td class="px-3 py-3 text-right font-semibold whitespace-nowrap">${angka(b.stok)} ${aman(b.satuan)}</td>
            <td class="px-3 py-3 text-right text-redup">${angka(b.stok_minimum)}</td>
            <td class="px-3 py-3 text-right whitespace-nowrap">${b.harga_jual === null ? '-' : rupiah(b.harga_jual)}${b.harga_per_kg ? '<span class="text-xs text-redup">/kg</span>' : ''}</td>
            <td class="px-3 py-3"><span class="lencana ${warna[b.status_stok]}">${b.status_stok[0].toUpperCase() + b.status_stok.slice(1)}</span></td>
            <td class="px-5 py-3 text-right whitespace-nowrap"><a href="${b.url_ubah}" class="text-sm font-semibold text-biru hover:underline">Ubah</a></td>
        </tr>`;

    async function cari() {
        const kata = kotakCari.value.trim();
        if (!kata) {
            // Batalkan pencarian yang masih berjalan agar responsnya tidak menimpa daftar awal
            permintaan?.abort();
            permintaan = null;
            badanTabel.innerHTML = isiAwal;
            if (infoCari) infoCari.textContent = teksAwal;
            paginasi?.classList.remove('hidden');
            return;
        }
        permintaan?.abort(); // batalkan pencarian lama yang belum selesai
        const ini = new AbortController();
        permintaan = ini;
        if (infoCari) infoCari.textContent = 'Mencari…';

        const param = new URLSearchParams(new FormData(formCari));
        try {
            const res = await fetch(`${kotakCari.dataset.cariLangsung}?${param}`, {
                headers: { Accept: 'application/json' },
                signal: ini.signal,
            });
            const json = await res.json();
            // Abaikan respons yang sudah tidak relevan (kotak dikosongkan / ada pencarian lebih baru)
            if (permintaan !== ini) return;
            if (json.status !== 'success') throw new Error(json.message);
            badanTabel.innerHTML = json.data.length
                ? json.data.map(baris).join('')
                : '<tr><td colspan="8" class="px-5 py-12 text-center text-redup">Tidak ada barang yang cocok.</td></tr>';
            if (infoCari) infoCari.textContent = json.message;
            paginasi?.classList.add('hidden');
            hubungkanPilihan();
        } catch (e) {
            if (e.name !== 'AbortError' && permintaan === ini && infoCari) infoCari.textContent = 'Pencarian gagal. Coba lagi.';
        }
    }

    kotakCari.addEventListener('input', () => {
        clearTimeout(jeda);
        jeda = setTimeout(cari, 400);
    });
    formCari?.addEventListener('submit', (e) => {
        e.preventDefault();
        clearTimeout(jeda);
        cari();
    });
}
