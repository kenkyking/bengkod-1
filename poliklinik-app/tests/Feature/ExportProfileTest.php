<?php

namespace Tests\Feature;

use App\Models\Obat;
use App\Models\Poli;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use Tests\TestCase;

class ExportProfileTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        $this->artisan('migrate');
        $this->withoutVite();
    }

    private function account(string $role): User
    {
        return User::create([
            'nama' => ucfirst($role).' Uji', 'role' => $role,
            'email' => $role.'@example.test', 'password' => 'lama123',
            'no_hp' => '08123456789', 'no_ktp' => '0123456789012345',
        ]);
    }

    public function test_admin_downloads_each_dataset_in_both_formats(): void
    {
        $this->actingAs($this->account('admin'));
        $poli = Poli::create(['nama_poli' => 'Umum', 'keterangan' => 'Poli umum']);
        $this->account('dokter')->update(['id_poli' => $poli->id]);
        $this->account('pasien');
        Obat::create(['nama_obat' => 'Obat Uji', 'kemasan' => '=1+1', 'stok' => 0, 'harga' => 15000]);

        foreach (['dokter', 'pasien', 'obat'] as $data) {
            $this->get("/admin/$data")->assertOk()
                ->assertSee("/admin/export/$data/excel")->assertSee("/admin/export/$data/pdf");
            $response = $this->get("/admin/export/$data/excel")->assertDownload("data-$data.xlsx");
            $file = $response->baseResponse->getFile()->getPathname();
            try {
                // Jangan gunakan binder ekspor saat membaca ulang angka dari XML.
                Cell::setValueBinder(new DefaultValueBinder);
                $sheet = (new Xlsx)->load($file)->getActiveSheet();
                $this->assertSame(2, $sheet->getHighestRow());
                $this->assertSame(ucfirst($data).' Uji', $sheet->getCell('A2')->getValue());
                if ($data === 'obat') {
                    $this->assertSame('s', $sheet->getCell('B2')->getDataType());
                    $this->assertSame(0, $sheet->getCell('C2')->getValue());
                    $this->assertSame(15000, $sheet->getCell('D2')->getValue());
                } else {
                    $this->assertSame('0123456789012345', $sheet->getCell('C2')->getValue());
                    $this->assertSame('08123456789', $sheet->getCell('D2')->getValue());
                    if ($data === 'dokter') {
                        $this->assertSame('Umum', $sheet->getCell('F2')->getValue());
                    }
                }
            } finally {
                unlink($file);
            }

            $pdf = $this->get("/admin/export/$data/pdf")->assertDownload("data-$data.pdf");
            $this->assertStringStartsWith('%PDF-', $pdf->getContent());
        }
    }

    public function test_access_restrictions(): void
    {
        $this->get('/profile')->assertRedirect('/login');
        $this->put('/profile/password')->assertRedirect('/login');
        $this->get('/admin/export/dokter/pdf')->assertRedirect('/login');
        foreach (['dokter', 'pasien'] as $role) {
            $this->actingAs($this->account($role));
            $this->get('/admin/export/pasien/excel')->assertForbidden();
            $this->get('/admin/export/obat/pdf')->assertForbidden();
        }
        $this->actingAs($this->account('admin'));
        $this->get('/admin/export/admin/pdf')->assertNotFound();
        $this->get('/admin/export/dokter/csv')->assertNotFound();
    }

    public function test_all_roles_can_change_their_own_password(): void
    {
        foreach (['admin', 'dokter', 'pasien'] as $role) {
            $user = $this->account($role);
            $this->actingAs($user)->get('/profile')->assertOk()->assertSee("/$role/dashboard");
            $this->put('/profile/password', [
                'current_password' => 'lama123', 'password' => 'baru123', 'password_confirmation' => 'baru123',
            ])->assertRedirect('/profile');
            $this->get('/profile')->assertSee('Password berhasil diubah.');
            $this->assertTrue(Hash::check('baru123', $user->fresh()->password));
            $this->assertFalse(Hash::check('lama123', $user->fresh()->password));
        }
    }

    public function test_invalid_input_shows_errors_without_changing_password(): void
    {
        $user = $this->account('pasien');
        $this->actingAs($user)->from('/profile')->put('/profile/password', [
            'current_password' => 'salah', 'password' => 'baru', 'password_confirmation' => 'beda',
        ])->assertSessionHasErrors(['current_password', 'password', 'password_confirmation']);
        $this->get('/profile')->assertSee('Password lama salah.')->assertSee('Password baru minimal 6 karakter.')
            ->assertSee('Konfirmasi tidak cocok dengan password baru.');
        $this->put('/profile/password', [
            'current_password' => 'lama123', 'password' => 'lama123', 'password_confirmation' => 'lama123',
        ])->assertSessionHasErrors('password');
        $this->assertSame($user->password, $user->fresh()->password);
    }
}
