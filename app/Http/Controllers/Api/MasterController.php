<?php

namespace App\Http\Controllers\Api;

use App\Models\Customer;
use App\Models\Distributor;
use App\Models\JenisBarang;
use App\Models\Rute;
use App\Models\Satuan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MasterController extends ApiController
{
    /** GET /api/v1/jenis-barang */
    public function jenisBarang(): JsonResponse
    {
        return $this->ok(JenisBarang::orderBy('nama')->get(['id', 'nama', 'kode_prefix']));
    }

    /** GET /api/v1/satuan */
    public function satuan(): JsonResponse
    {
        return $this->ok(Satuan::orderBy('nama')->get(['id', 'nama']));
    }

    /** GET /api/v1/rute */
    public function rute(): JsonResponse
    {
        return $this->ok(Rute::withCount('customer')->orderBy('kode')->get(['id', 'kode', 'nama']));
    }

    /** GET /api/v1/rute/{rute}/customer */
    public function customerRute(Rute $rute): JsonResponse
    {
        $data = $rute->customer()->where('is_active', true)->orderByRaw('urutan IS NULL, urutan')->orderBy('nama_toko')->get([
            'id', 'nama_toko', 'daerah', 'no_telp', 'latitude', 'longitude', 'urutan', 'jenis_langganan',
        ]);

        return $this->ok($data);
    }

    /** PATCH /api/v1/customer/{customer}/lokasi  { latitude, longitude }  (khusus pemilik) */
    public function lokasiCustomer(Request $request, Customer $customer): JsonResponse
    {
        $data = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ]);
        $customer->update($data);

        return $this->ok($customer->only(['id', 'nama_toko', 'latitude', 'longitude']), 'Lokasi toko disimpan');
    }

    /** GET /api/v1/distributor?search= */
    public function distributor(Request $request): JsonResponse
    {
        $q = Distributor::where('is_active', true);
        if ($s = $request->query('search')) {
            $q->where('nama', 'like', "%{$s}%");
        }

        return $this->ok($q->orderBy('nama')->get(['id', 'nama', 'kota', 'no_telp']));
    }

    /** POST /api/v1/distributor  { nama, kota?, no_telp? }  (petugas gudang juga boleh) */
    public function simpanDistributor(Request $request): JsonResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'kota' => ['nullable', 'string', 'max:100'],
            'no_telp' => ['nullable', 'string', 'max:30'],
        ]);

        $distributor = Distributor::firstOrCreate(
            ['nama' => $data['nama']],
            $data + ['created_by' => $request->user()->id],
        );

        return $this->ok($distributor, 'Distributor disimpan', 201);
    }
}
