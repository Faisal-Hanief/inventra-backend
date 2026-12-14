# Uji alur stok INVENTRA lewat API (jalankan saat "php artisan serve" aktif)
# Cara pakai:  powershell -ExecutionPolicy Bypass -File .\uji\uji-alur-stok.ps1
# WAJIB jalankan "php artisan migrate:fresh --seed" sebelum menguji ulang,
# karena skrip ini membuat perjalanan Rute A dan mengubah stok.

$base = "http://127.0.0.1:8000/api/v1"

function Api($method, $path, $token, $body = $null) {
    $h = @{ Accept = "application/json" }
    if ($token) { $h.Authorization = "Bearer $token" }
    try {
        if ($body) {
            return Invoke-RestMethod -Method $method -Uri "$base/$path" -Headers $h -ContentType "application/json" -Body ($body | ConvertTo-Json -Depth 6)
        }
        return Invoke-RestMethod -Method $method -Uri "$base/$path" -Headers $h
    } catch {
        $msg = $_.ErrorDetails.Message
        if ($msg) { return ($msg | ConvertFrom-Json) }
        return [pscustomobject]@{ success = $false; message = $_.Exception.Message }
    }
}

function Cek($judul, $res, $harusBerhasil = $true) {
    # 404 / error jaringan selalu dianggap gagal, termasuk untuk tes penolakan
    $ok = ($res.success -eq $harusBerhasil) -and ($res.message -notmatch "Not Found|tidak ditemukan|Unable to connect")
    $tanda = if ($ok) { "LULUS" } else { "GAGAL" }
    Write-Host ("[{0}] {1} -> {2}" -f $tanda, $judul, $res.message) -ForegroundColor $(if ($ok) { "Green" } else { "Red" })
}

function Stok($kode, $token) { (Api GET "barang/kode/$kode" $token).data.stok }

# 1. Login dua peran
$tp = (Api POST "login" $null @{ username = "pemilik"; password = "password123" }).data.token
$tg = (Api POST "login" $null @{ username = "gudang";  password = "password123" }).data.token
Write-Host "Token pemilik dan gudang didapat" -ForegroundColor Cyan

$terpal  = (Api GET "barang/kode/TRP-4X6" $tg).data
$tambang = (Api GET "barang/kode/TMB-5MM" $tg).data
$rute    = (Api GET "rute" $tg).data | Where-Object kode -eq "A"
$arno    = (Api GET "rute/$($rute.id)/customer" $tg).data | Where-Object nama_toko -eq "Arno"
Write-Host ("Stok awal: Terpal 4x6 = {0} pcs, Tambang 5 mm = {1} kg" -f $terpal.stok, $tambang.stok) -ForegroundColor Cyan

# 2. Barang masuk (petugas gudang): surat jalan 25, diterima 24 -> stok +24, ada selisih
$bm = Api POST "barang-masuk" $tg @{
    no_dokumen = "A 09989"; tanggal_terima = (Get-Date -Format "yyyy-MM-dd"); nama_ekspedisi = "Expedisi Usaha Jaya Mandiri"
    items = @(@{ barang_id = $terpal.id; jumlah_dokumen = 25; jumlah_diterima = 24; nama_di_dokumen = "Terpal 4x6 Singamas" })
}
Cek "Barang masuk dengan selisih" $bm
Write-Host ("  Stok Terpal 4x6 sekarang {0} (harus +24)" -f (Stok "TRP-4X6" $tg))

# 3. Buat perjalanan dan muat barang (petugas gudang)
$pj = Api POST "perjalanan" $tg @{ rute_id = $rute.id; tanggal_rencana = (Get-Date -Format "yyyy-MM-dd") }
Cek "Buat perjalanan Rute A" $pj
$idPj = $pj.data.id
Cek "Muat Terpal 4x6 (20 pesanan + 10 cadangan)" (Api PUT "perjalanan/$idPj/muatan/$($terpal.id)" $tg @{ jumlah_pesanan = 20; jumlah_cadangan = 10 })
Cek "Muat Tambang 5 mm (60 + 20 kg)" (Api PUT "perjalanan/$idPj/muatan/$($tambang.id)" $tg @{ jumlah_pesanan = 60; jumlah_cadangan = 20 })
Write-Host ("  Stok gudang: Terpal {0}, Tambang {1} (harus -30 dan -80)" -f (Stok "TRP-4X6" $tg), (Stok "TMB-5MM" $tg))
Cek "Muat melebihi stok harus DITOLAK" (Api PUT "perjalanan/$idPj/muatan/$($terpal.id)" $tg @{ jumlah_pesanan = 9999; jumlah_cadangan = 0 }) $false

# 4. Berangkat
Cek "Berangkat" (Api PATCH "perjalanan/$idPj/berangkat" $tg)
Cek "Ubah muatan setelah berangkat harus DITOLAK" (Api PUT "perjalanan/$idPj/muatan/$($terpal.id)" $tg @{ jumlah_pesanan = 1; jumlah_cadangan = 0 }) $false

# 5. Penjualan (pemilik) - contoh nota No. 1977
$tgl = Get-Date -Format "yyyy-MM-dd"
Cek "Petugas gudang catat penjualan harus DITOLAK" (Api POST "perjalanan/$idPj/penjualan" $tg @{ tanggal = $tgl; metode_bayar = "tempo"; items = @(@{ barang_id = $tambang.id; jumlah = 1; harga_satuan = 52000 }) }) $false
$pjl = Api POST "perjalanan/$idPj/penjualan" $tp @{
    customer_id = $arno.id; tanggal = $tgl; metode_bayar = "tempo"
    items = @(@{ barang_id = $tambang.id; jumlah = 28.6; harga_satuan = 52000; sudah_dicek = $true })
}
Cek "Penjualan Arno 28,6 kg x Rp52.000 (tempo)" $pjl
Write-Host ("  No. {0}, total Rp{1} (harus 1487200)" -f $pjl.data.no_penjualan, $pjl.data.total)
Cek "Penjualan cash Terpal 4x6: 12 pcs" (Api POST "perjalanan/$idPj/penjualan" $tp @{ tanggal = $tgl; metode_bayar = "cash"; items = @(@{ barang_id = $terpal.id; jumlah = 12; harga_satuan = 168000 }) })
Cek "Jual melebihi barang di mobil harus DITOLAK" (Api POST "perjalanan/$idPj/penjualan" $tp @{ tanggal = $tgl; metode_bayar = "cash"; items = @(@{ barang_id = $terpal.id; jumlah = 100; harga_satuan = 168000 }) }) $false

# 6. Catat sisa (petugas gudang): Terpal harus sisa 18, Tambang harus sisa 51,4
Cek "Sisa tidak cocok tanpa keterangan harus DITOLAK" (Api POST "perjalanan/$idPj/sisa" $tg @{ items = @(@{ barang_id = $terpal.id; jumlah_sisa = 17 }, @{ barang_id = $tambang.id; jumlah_sisa = 51.4 }) }) $false
Cek "Sisa dengan keterangan" (Api POST "perjalanan/$idPj/sisa" $tg @{ keterangan = "1 terpal rusak, ditinggal di toko"; items = @(@{ barang_id = $terpal.id; jumlah_sisa = 17 }, @{ barang_id = $tambang.id; jumlah_sisa = 51.4 }) })
Write-Host ("  Stok akhir: Terpal {0}, Tambang {1}" -f (Stok "TRP-4X6" $tg), (Stok "TMB-5MM" $tg))

# 7. Penyesuaian stok dan dashboard (pemilik)
Cek "Penyesuaian stok oleh pemilik" (Api POST "penyesuaian-stok" $tp @{ barang_id = $terpal.id; stok_fisik = 110; alasan = "Hitung ulang gudang" })
$d = (Api GET "dashboard" $tp).data
Write-Host ("Dashboard: omzet bulan ini Rp{0} (cash {1}, tempo {2}), stok habis {3}, menipis {4}" -f $d.omzet.total, $d.omzet.cash, $d.omzet.tempo, $d.stok.habis, $d.stok.menipis) -ForegroundColor Cyan
$d.terlaris | Format-Table nama, jumlah, satuan, omzet
