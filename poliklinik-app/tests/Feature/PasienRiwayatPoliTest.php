<?php

namespace Tests\Feature;

use App\Models\DaftarPoli;
use App\Models\DetailPeriksa;
use App\Models\JadwalPeriksa;
use App\Models\Obat;
use App\Models\Periksa;
use App\Models\Poli;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PasienRiwayatPoliTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Isolate tests on in-memory SQLite so local MySQL data is never modified.
        Config::set('database.default', 'sqlite');
        Config::set('database.connections.sqlite.database', ':memory:');
        DB::purge('sqlite');
        DB::reconnect('sqlite');

        $this->artisan('migrate');
    }

    private function createPasien(string $nama, string $email): User
    {
        return User::create([
            'nama' => $nama,
            'email' => $email,
            'password' => Hash::make('password'),
            'role' => 'pasien',
            'no_rm' => '202612-001',
        ]);
    }

    private function createDokterWithPoli(string $namaDokter, string $email, string $namaPoli): array
    {
        $poli = Poli::create([
            'nama_poli' => $namaPoli,
            'keterangan' => 'Layanan ' . $namaPoli,
        ]);

        $dokter = User::create([
            'nama' => $namaDokter,
            'email' => $email,
            'password' => Hash::make('password'),
            'role' => 'dokter',
            'id_poli' => $poli->id,
        ]);

        return [$poli, $dokter];
    }

    public function test_guest_and_non_pasien_cannot_access_riwayat_pendaftaran(): void
    {
        $this->get('/pasien/riwayat')->assertRedirect('/login');

        [, $dokter] = $this->createDokterWithPoli('Dr. Budi', 'dokter-test@example.com', 'Poli Umum');
        $this->actingAs($dokter)->get('/pasien/riwayat')->assertStatus(403);
    }

    public function test_riwayat_shows_only_logged_in_patient_registrations_ordered_newest_first(): void
    {
        $pasienA = $this->createPasien('Pasien A', 'pasiena@example.com');
        $pasienB = $this->createPasien('Pasien B', 'pasienb@example.com');

        [, $dokterUmum] = $this->createDokterWithPoli('Dr. Andi', 'andi@example.com', 'Poli Umum');
        [, $dokterGigi] = $this->createDokterWithPoli('Dr. Citra', 'citra@example.com', 'Poli Gigi');

        $jadwalLama = JadwalPeriksa::create([
            'id_dokter' => $dokterUmum->id,
            'hari' => 'Senin',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '11:00:00',
        ]);

        $jadwalBaru = JadwalPeriksa::create([
            'id_dokter' => $dokterGigi->id,
            'hari' => 'Rabu',
            'jam_mulai' => '13:00:00',
            'jam_selesai' => '16:00:00',
        ]);

        $daftarLama = DaftarPoli::create([
            'id_pasien' => $pasienA->id,
            'id_jadwal' => $jadwalLama->id,
            'keluhan' => 'Demam ringan',
            'no_antrian' => 1,
        ]);
        DaftarPoli::where('id', $daftarLama->id)->update([
            'created_at' => Carbon::now()->subDays(3),
        ]);

        $daftarBaru = DaftarPoli::create([
            'id_pasien' => $pasienA->id,
            'id_jadwal' => $jadwalBaru->id,
            'keluhan' => 'Sakit gigi',
            'no_antrian' => 4,
        ]);
        DaftarPoli::where('id', $daftarBaru->id)->update([
            'created_at' => Carbon::now()->subHour(),
        ]);

        // Registration belonging to another patient must never appear
        DaftarPoli::create([
            'id_pasien' => $pasienB->id,
            'id_jadwal' => $jadwalLama->id,
            'keluhan' => 'Keluhan Rahasia Pasien B',
            'no_antrian' => 99,
        ]);

        // Mark older registration as examined
        Periksa::create([
            'id_daftar_poli' => $daftarLama->id,
            'tgl_periksa' => Carbon::now()->subDays(2),
            'catatan' => 'Istirahat cukup',
            'biaya_periksa' => 175000,
        ]);

        $response = $this->actingAs($pasienA)->get('/pasien/riwayat');

        $response->assertStatus(200);
        $response->assertSeeInOrder(['Poli Gigi', 'Poli Umum']);
        $response->assertSee('Dr. Citra');
        $response->assertSee('Dr. Andi');
        $response->assertSee('Rabu');
        $response->assertSee('Senin');
        $response->assertSee('4');
        $response->assertSee('1');
        $response->assertSee('Belum Diperiksa');
        $response->assertSee('Sudah Diperiksa');
        $response->assertSee(route('pasien.riwayat.show', $daftarLama->id), false);
        $response->assertDontSee(route('pasien.riwayat.show', $daftarBaru->id), false);
        $response->assertDontSee('Dr. Rahasia');
        $response->assertDontSee('>99<', false);
    }

    public function test_detail_page_displays_doctor_notes_medications_and_total_cost(): void
    {
        $pasien = $this->createPasien('Siti Aminah', 'siti@example.com');
        [, $dokter] = $this->createDokterWithPoli('Dr. Hendra', 'hendra@example.com', 'Poli Anak');

        $jadwal = JadwalPeriksa::create([
            'id_dokter' => $dokter->id,
            'hari' => 'Jumat',
            'jam_mulai' => '09:00:00',
            'jam_selesai' => '12:00:00',
        ]);

        $daftar = DaftarPoli::create([
            'id_pasien' => $pasien->id,
            'id_jadwal' => $jadwal->id,
            'keluhan' => 'Batuk berdahak',
            'no_antrian' => 2,
        ]);

        $obat1 = Obat::create([
            'nama_obat' => 'Ambroxol 30mg',
            'kemasan' => 'Strip 10 Tablet',
            'harga' => 15000,
            'stok' => 50,
        ]);
        $obat2 = Obat::create([
            'nama_obat' => 'Paracetamol 500mg',
            'kemasan' => 'Strip 10 Tablet',
            'harga' => 10000,
            'stok' => 40,
        ]);

        $periksa = Periksa::create([
            'id_daftar_poli' => $daftar->id,
            'tgl_periksa' => Carbon::create(2026, 12, 1, 10, 30, 0),
            'catatan' => 'Minum obat setelah makan dan perbanyak air putih.',
            'biaya_periksa' => 175000,
        ]);

        DetailPeriksa::create(['id_periksa' => $periksa->id, 'id_obat' => $obat1->id]);
        DetailPeriksa::create(['id_periksa' => $periksa->id, 'id_obat' => $obat2->id]);

        $response = $this->actingAs($pasien)->get('/pasien/riwayat/' . $daftar->id);

        $response->assertStatus(200);
        $response->assertSee('Minum obat setelah makan dan perbanyak air putih.');
        $response->assertSee('Ambroxol 30mg');
        $response->assertSee('Paracetamol 500mg');
        $response->assertSee('Rp 175.000');
    }

    public function test_patient_cannot_access_other_patients_or_unexamined_detail_page(): void
    {
        $pasienA = $this->createPasien('Pasien A', 'pa@example.com');
        $pasienB = $this->createPasien('Pasien B', 'pb@example.com');
        [, $dokter] = $this->createDokterWithPoli('Dr. Eko', 'eko@example.com', 'Poli Mata');

        $jadwal = JadwalPeriksa::create([
            'id_dokter' => $dokter->id,
            'hari' => 'Selasa',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '10:00:00',
        ]);

        $daftarBelumDiperiksa = DaftarPoli::create([
            'id_pasien' => $pasienA->id,
            'id_jadwal' => $jadwal->id,
            'keluhan' => 'Mata merah',
            'no_antrian' => 1,
        ]);

        $daftarPasienB = DaftarPoli::create([
            'id_pasien' => $pasienB->id,
            'id_jadwal' => $jadwal->id,
            'keluhan' => 'Mata buram',
            'no_antrian' => 2,
        ]);

        Periksa::create([
            'id_daftar_poli' => $daftarPasienB->id,
            'tgl_periksa' => now(),
            'catatan' => 'Rahasia',
            'biaya_periksa' => 150000,
        ]);

        $this->actingAs($pasienA)->get('/pasien/riwayat/' . $daftarBelumDiperiksa->id)->assertStatus(404);
        $this->actingAs($pasienA)->get('/pasien/riwayat/' . $daftarPasienB->id)->assertStatus(404);
    }

    public function test_empty_state_and_no_medication_fallback_render_cleanly(): void
    {
        $pasienBaru = $this->createPasien('Pasien Baru', 'baru@example.com');

        $emptyResponse = $this->actingAs($pasienBaru)->get('/pasien/riwayat');
        $emptyResponse->assertStatus(200);
        $emptyResponse->assertSee('Belum ada riwayat pendaftaran poli');
        $emptyResponse->assertSee(route('pasien.daftar'), false);
        $emptyResponse->assertSee(route('pasien.riwayat.index'), false);

        [, $dokter] = $this->createDokterWithPoli('Dr. Sinta', 'sinta@example.com', 'Poli THT');
        $jadwal = JadwalPeriksa::create([
            'id_dokter' => $dokter->id,
            'hari' => 'Kamis',
            'jam_mulai' => '10:00:00',
            'jam_selesai' => '12:00:00',
        ]);

        $daftar = DaftarPoli::create([
            'id_pasien' => $pasienBaru->id,
            'id_jadwal' => $jadwal->id,
            'keluhan' => 'Telinga berdengung',
            'no_antrian' => 1,
        ]);

        Periksa::create([
            'id_daftar_poli' => $daftar->id,
            'tgl_periksa' => now(),
            'catatan' => null,
            'biaya_periksa' => 150000,
        ]);

        $detailResponse = $this->actingAs($pasienBaru)->get('/pasien/riwayat/' . $daftar->id);
        $detailResponse->assertStatus(200);
        $detailResponse->assertSee('Tidak ada catatan dokter.');
        $detailResponse->assertSee('Tidak ada obat yang diresepkan.');
        $detailResponse->assertSee('Rp 150.000');
    }
}
