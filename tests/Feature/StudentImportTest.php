<?php

namespace Tests\Feature;

use App\Livewire\Admin\UserManagement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class StudentImportTest extends TestCase
{
    use RefreshDatabase;

    private function csv(string $content): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('siswa.csv', $content);
    }

    public function test_admin_imports_students_from_spreadsheet(): void
    {
        User::factory()->create(['role' => 'pembeli', 'email' => 'lama@sekolah.id', 'nis' => '1001']);

        $file = $this->csv(implode("\n", [
            'nama,email,nis',
            'Andi Pratama,andi@sekolah.id,2001',
            'Budi Santoso,BUDI@sekolah.id,',
            'Siswa Lama,lama@sekolah.id,3001',
            'NIS Kembar,kembar@sekolah.id,1001',
            ',tanpa-nama@sekolah.id,4001',
            'Email Salah,bukan-email,4002',
            'Andi Dobel,andi@sekolah.id,5001',
            ',,',
        ]));

        $component = Livewire::actingAs(User::factory()->create(['role' => 'admin']))
            ->test(UserManagement::class)
            ->set('importFile', $file)
            ->call('importStudents')
            ->assertHasNoErrors();

        $result = $component->get('importResult');
        $this->assertSame(2, $result['created']);
        $this->assertSame([4, 5, 6, 7, 8], array_column($result['skipped'], 'line'));

        $andi = User::where('email', 'andi@sekolah.id')->first();
        $this->assertSame('pembeli', $andi->role);
        $this->assertSame(100, $andi->credit_score);
        $this->assertSame('2001', $andi->nis);
        $this->assertTrue(Hash::check('password', $andi->password));

        $this->assertNull(User::where('email', 'budi@sekolah.id')->value('nis'));
        $this->assertSame(3, User::where('role', 'pembeli')->count());
    }

    public function test_import_rejects_non_spreadsheet_files(): void
    {
        Livewire::actingAs(User::factory()->create(['role' => 'admin']))
            ->test(UserManagement::class)
            ->set('importFile', UploadedFile::fake()->create('foto.png', 10, 'image/png'))
            ->call('importStudents')
            ->assertHasErrors('importFile');

        $this->assertSame(0, User::where('role', 'pembeli')->count());
    }

    public function test_admin_downloads_import_template(): void
    {
        Livewire::actingAs(User::factory()->create(['role' => 'admin']))
            ->test(UserManagement::class)
            ->call('downloadTemplate')
            ->assertFileDownloaded('template-import-siswa.xlsx');
    }
}
