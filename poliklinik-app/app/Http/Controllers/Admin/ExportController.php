<?php

namespace App\Http\Controllers\Admin;

use App\Exports\DataExport;
use App\Http\Controllers\Controller;
use App\Models\Obat;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Maatwebsite\Excel\Facades\Excel;

class ExportController extends Controller
{
    public function __invoke(string $data, string $format)
    {
        if ($format === 'excel' && (! extension_loaded('zip') || ! extension_loaded('gd'))) {
            return back()->with('error', 'Ekspor Excel membutuhkan ekstensi PHP ZIP dan GD. Aktifkan keduanya lalu jalankan ulang server.');
        }

        if ($data === 'obat') {
            $headings = ['Nama Obat', 'Kemasan', 'Stok', 'Harga (Rp)'];
            $rows = Obat::orderBy('nama_obat')->get()->map(fn (Obat $obat) => [
                $obat->nama_obat, $obat->kemasan, (int) $obat->stok, (int) $obat->harga,
            ]);
        } else {
            $dokter = $data === 'dokter';
            $headings = ['Nama '.ucfirst($data), 'Email', 'No. KTP', 'No. HP', 'Alamat'];
            $query = User::where('role', $data)->orderBy('nama');
            if ($dokter) {
                $headings[] = 'Poli';
                $query->with('poli');
            }

            $rows = $query->get()->map(function (User $user) use ($dokter) {
                $row = [$user->nama, $user->email, $user->no_ktp, $user->no_hp, $user->alamat];
                if ($dokter) {
                    $row[] = $user->poli?->nama_poli ?? 'Belum Dipilih';
                }

                return $row;
            });
        }

        $filename = 'data-'.$data;
        if ($format === 'excel') {
            return Excel::download(new DataExport($headings, $rows), $filename.'.xlsx');
        }

        return Pdf::loadView('admin.export', compact('data', 'headings', 'rows'))
            ->setPaper('a4', $data === 'obat' ? 'portrait' : 'landscape')
            ->download($filename.'.pdf');
    }
}
