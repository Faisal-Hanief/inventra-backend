<?php

/*
 * Isi website profil Mega Buwana.
 * Nilai null = belum ada data dari mitra, bagiannya otomatis disembunyikan atau diberi tanda.
 */
return [
    'nama' => 'Mega Buwana',
    'pemilik' => 'Bapak Rusli',
    'alamat' => 'Gg. Abd Manaf II No. 38, Keteguhan, Telukbetung Timur, Bandar Lampung 35235',

    // Format internasional tanpa tanda +, contoh: 6281234567890
    'whatsapp' => '6281272382838',
    // Titik toko di Google Maps
    'koordinat' => '-5.462045606839209,105.24658848919692',
    'maps' => 'https://maps.app.goo.gl/X6Kx2BsRuBWFN1gx6',
    // Sejarah singkat toko (tahun berdiri, awal usaha)
    'sejarah' => null,

    // Simpan foto di public/images/mega-buwana/ dengan nama berkas di bawah ini
    // Logo toko. Selama berkasnya belum ada, logo INVENTRA yang tampil.
    'logo' => 'logo.svg',
    'foto_toko' => 'toko-depan.jpg',
    'foto_mobil' => 'mobil-box.jpg',
    'galeri' => [
        'toko-depan.jpg' => 'Tampak depan toko',
        'gudang.jpg' => 'Gudang penyimpanan',
        'mobil-box.jpg' => 'Mobil box pengantar barang',
        'muat-barang.jpg' => 'Proses muat barang',
        'terpal.jpg' => 'Terpal',
        'tambang.jpg' => 'Tambang',
    ],
];
