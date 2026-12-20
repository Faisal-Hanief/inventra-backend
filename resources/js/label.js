// Gambar QR code untuk setiap label (isi QR = kode barang, sama dengan yang dibaca aplikasi mobile)
import QRCode from 'qrcode';

document.querySelectorAll('[data-qr]').forEach(async (el) => {
    el.innerHTML = await QRCode.toString(el.dataset.qr, { type: 'svg', margin: 0, errorCorrectionLevel: 'M' });
    el.querySelector('svg')?.setAttribute('class', 'size-full');
});
