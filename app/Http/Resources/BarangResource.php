<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BarangResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'kode_barang' => $this->kode_barang,
            'nama' => $this->nama,
            'jenis' => $this->jenisBarang?->nama,
            'jenis_barang_id' => $this->jenis_barang_id,
            'ukuran' => $this->ukuran,
            'merek' => $this->merek,
            'satuan' => $this->satuan?->nama,
            'harga_jual' => $this->harga_jual !== null ? (float) $this->harga_jual : null,
            'harga_per_kg' => (bool) $this->harga_per_kg, // true: harga_jual per kg, stok dalam bal
            'stok' => (float) $this->stok,
            'stok_minimum' => (float) $this->stok_minimum,
            'status_stok' => $this->status_stok,
            'is_active' => $this->is_active,
        ];
    }
}
