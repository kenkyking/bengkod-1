<?php

namespace App\Http\Controllers\Dokter;

use App\Http\Controllers\Controller;
use App\Models\DaftarPoli;
use App\Models\DetailPeriksa;
use App\Models\Obat;
use App\Models\Periksa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PeriksaPasienController extends Controller
{
    public function index()
    {
        $dokterId = Auth::id();

        $daftarPasien = DaftarPoli::with(['pasien', 'jadwalPeriksa', 'periksas'])
            ->whereHas('jadwalPeriksa', function ($query) use ($dokterId) {
                $query->where('id_dokter', $dokterId);
            })
            ->orderBy('no_antrian')
            ->get();

        return view('dokter.periksa-pasien.index', compact('daftarPasien'));
    }

    public function create($id)
    {
        $obats = Obat::all();
        return view('dokter.periksa-pasien.create', compact('obats', 'id'));
    }

public function store(Request $request)
    {
        $request->validate([
            'obat_json' => 'required',
            'catatan' => 'nullable|string',
            'biaya_periksa' => 'required|integer',
        ]);

        $obatIds = json_decode($request->obat_json, true);

        // 1. CAPSTONE: HANDLING STOK HABIS (Validasi sebelum simpan)
       
        if (!empty($obatIds)) {
            foreach ($obatIds as $idObat) {
                $obat = Obat::find($idObat);
                
                // Jika obat tidak ada atau stoknya habis, batalkan proses
                if (!$obat || $obat->stok <= 0) {
                    return redirect()->back()
                        ->withErrors(['obat_json' => 'Maaf, stok obat ' . ($obat ? $obat->nama_obat : 'tidak ditemukan') . ' sudah habis!'])
                        ->withInput();
                }
            }
        }

        
        // 2. PROSES SIMPAN PERIKSA UTAMA
        
        $periksa = Periksa::create([
            'id_daftar_poli' => $request->id_daftar_poli,
            'tgl_periksa' => now(),
            'catatan' => $request->catatan,
            'biaya_periksa' => $request->biaya_periksa + 150000,
        ]);

      
        // 3. CAPSTONE: SIMPAN DETAIL & KURANGI STOK OTOMATIS
        
        if (!empty($obatIds)) {
            foreach ($obatIds as $idObat) {
                // Simpan ke tabel detail_periksa
                DetailPeriksa::create([
                    'id_periksa' => $periksa->id,
                    'id_obat' => $idObat,
                ]);

                // Kurangi stok obat secara otomatis
                $obat = Obat::find($idObat);
                if ($obat) {
                    $obat->decrement('stok'); 
                }
            }
        }

        return redirect()->route('periksa-pasien.index')->with('success', 'Data periksa berhasil disimpan dan stok obat telah disesuaikan.');
    }
}