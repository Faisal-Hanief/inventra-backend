// Peta rute: di "Rute & toko" (lihat pin + tandai lokasi) dan di detail perjalanan
// (hijau = sudah dikunjungi, abu-abu = belum).
import L from 'leaflet';
import 'leaflet/dist/leaflet.css';

const wadah = document.getElementById('peta-rute');

if (wadah) {
    const toko = JSON.parse(wadah.dataset.toko);
    const ada = toko.filter((t) => t.lat !== null);
    const peta = L.map(wadah, { zoomControl: true });

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap',
    }).addTo(peta);

    // Pin bernomor sesuai urutan kunjungan
    const pin = (no, warna) =>
        L.divIcon({
            className: '',
            html: `<div style="background:${warna};color:#fff;width:28px;height:28px;border-radius:50% 50% 50% 0;transform:rotate(-45deg);display:grid;place-items:center;border:2px solid #fff;box-shadow:0 2px 6px rgb(0 0 0/.3)"><span style="transform:rotate(45deg);font:700 12px sans-serif">${no}</span></div>`,
            iconSize: [28, 28],
            iconAnchor: [14, 28],
        });

    // t.sudah: true/false hanya ada di detail perjalanan; tanpa itu pin biru
    const warnaPin = (t) => (t.sudah === undefined ? '#2563eb' : t.sudah ? '#16a34a' : '#94a3b8');
    const keterangan = (t) => (t.sudah === undefined ? '' : t.sudah ? '<br><i>Sudah dikunjungi</i>' : '<br><i>Belum dikunjungi</i>');

    ada.forEach((t) =>
        L.marker([t.lat, t.lng], { icon: pin(t.no, warnaPin(t)) })
            .addTo(peta)
            .bindPopup(`<b>${t.no}. ${t.nama}</b><br>${t.daerah ?? ''}${keterangan(t)}`),
    );
    if (ada.length > 1) {
        L.polyline(ada.map((t) => [t.lat, t.lng]), { color: '#1e3a8a', weight: 3, opacity: 0.5, dashArray: '6 6' }).addTo(peta);
    }

    if (ada.length) {
        peta.fitBounds(L.latLngBounds(ada.map((t) => [t.lat, t.lng])).pad(0.3), { maxZoom: 15 });
    } else {
        peta.setView([-5.3971, 105.2668], 11); // Bandar Lampung
    }

    // --- Mode tandai lokasi ---
    const form = document.getElementById('form-lokasi');
    const pilih = form?.querySelector('[data-pilih-toko]');
    const lat = form?.querySelector('[name=latitude]');
    const lng = form?.querySelector('[name=longitude]');
    const info = form?.querySelector('[data-info-lokasi]');
    const simpan = form?.querySelector('[data-simpan-lokasi]');
    let penanda = null;

    function taruh(latlng, geser = true) {
        if (!pilih?.value) {
            info.textContent = 'Pilih toko dulu, lalu klik peta.';
            return;
        }
        if (!penanda) {
            penanda = L.marker(latlng, { icon: pin('★', '#dc2626'), draggable: true }).addTo(peta);
            penanda.on('dragend', () => taruh(penanda.getLatLng(), false));
        }
        penanda.setLatLng(latlng);
        lat.value = latlng.lat.toFixed(7);
        lng.value = latlng.lng.toFixed(7);
        info.textContent = `${lat.value}, ${lng.value} · geser pin merah jika kurang tepat`;
        simpan.disabled = false;
        if (geser) peta.panTo(latlng);
    }

    if (form) peta.on('click', (e) => taruh(e.latlng, false));

    pilih?.addEventListener('change', () => {
        const t = toko.find((x) => String(x.id) === pilih.value);
        form.action = form.dataset.aksi.replace('__ID__', pilih.value);
        simpan.disabled = true;
        if (t?.lat !== null && t) {
            taruh(L.latLng(t.lat, t.lng));
            simpan.disabled = true;
            info.textContent = 'Lokasi tersimpan ditampilkan. Klik peta untuk mengubah.';
        } else {
            info.textContent = 'Klik peta di lokasi toko.';
        }
    });

    form?.querySelector('[data-lokasi-saya]')?.addEventListener('click', () => {
        if (!navigator.geolocation) return (info.textContent = 'Browser tidak mendukung lokasi.');
        info.textContent = 'Mencari lokasi perangkat…';
        navigator.geolocation.getCurrentPosition(
            (p) => {
                const ll = L.latLng(p.coords.latitude, p.coords.longitude);
                peta.setView(ll, 17);
                taruh(ll);
            },
            () => (info.textContent = 'Lokasi perangkat tidak bisa diambil. Izinkan akses lokasi di browser.'),
            { enableHighAccuracy: true, timeout: 10000 },
        );
    });

    // Cari daerah (OpenStreetMap Nominatim)
    const cari = form?.querySelector('[data-cari-daerah]');
    form?.querySelector('[data-tombol-cari]')?.addEventListener('click', async () => {
        const kata = cari.value.trim();
        if (!kata) return;
        info.textContent = 'Mencari…';
        try {
            const url = `https://nominatim.openstreetmap.org/search?format=json&limit=1&countrycodes=id&q=${encodeURIComponent(kata + ', Lampung')}`;
            const hasil = await (await fetch(url, { headers: { 'Accept-Language': 'id' } })).json();
            if (!hasil.length) return (info.textContent = `"${kata}" tidak ditemukan. Coba nama kecamatan/desa.`);
            peta.setView([hasil[0].lat, hasil[0].lon], 15);
            info.textContent = 'Daerah ditemukan. Klik peta tepat di lokasi toko.';
        } catch {
            info.textContent = 'Pencarian gagal. Periksa koneksi internet.';
        }
    });
    cari?.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') {
            e.preventDefault();
            form.querySelector('[data-tombol-cari]').click();
        }
    });
}
