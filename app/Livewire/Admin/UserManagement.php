<?php

namespace App\Livewire\Admin;

use App\Exports\StudentTemplateExport;
use App\Imports\StudentsImport;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Hash;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;
use Maatwebsite\Excel\Facades\Excel;

#[Layout('components.layouts.app')]
class UserManagement extends Component
{
    use WithFileUploads;

    public $name = '';

    public $email = '';

    public $nis = '';

    public $editingUserId = null;

    public $edit_name = '';

    public $edit_nis = '';

    public string $search = '';

    public string $sortBy = 'name';

    public $importFile;

    public ?array $importResult = null;

    public function render()
    {
        $sortColumn = in_array($this->sortBy, ['name', 'credit_score', 'created_at'], true) ? $this->sortBy : 'name';
        $sortDirection = $sortColumn === 'name' ? 'asc' : 'desc';

        $students = User::where('role', 'pembeli')
            ->when(trim($this->search) !== '', function ($query) {
                $keyword = '%'.trim($this->search).'%';
                $query->where(fn ($q) => $q->where('name', 'like', $keyword)
                    ->orWhere('email', 'like', $keyword)
                    ->orWhere('nis', 'like', $keyword));
            })
            ->orderBy($sortColumn, $sortDirection)
            ->get();

        return view('livewire.admin.user-management', compact('students'));
    }

    public function createUser()
    {
        $this->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'nis' => 'nullable|string|unique:users,nis',
        ]);

        try {
            User::create([
                'name' => $this->name,
                'email' => $this->email,
                'nis' => $this->nis ?: null,
                'password' => Hash::make('password'),
                'role' => 'pembeli',
                'credit_score' => 100,
            ]);

            $this->reset(['name', 'email', 'nis']);
            session()->flash('success', 'Akun siswa berhasil dibuat dengan password default "password".');
        } catch (QueryException $e) {
            $this->addError('nis', 'Terjadi kesalahan basis data (kemungkinan NIS sudah terdaftar).');
        }
    }

    public function editUser($userId)
    {
        $user = User::where('role', 'pembeli')->findOrFail($userId);
        $this->editingUserId = $user->id;
        $this->edit_name = $user->name;
        $this->edit_nis = $user->nis;
    }

    public function cancelEdit()
    {
        $this->reset(['editingUserId', 'edit_name', 'edit_nis']);
    }

    public function updateUser()
    {
        $this->validate([
            'edit_name' => 'required|string|max:255',
            'edit_nis' => 'nullable|string|unique:users,nis,'.$this->editingUserId,
        ]);

        try {
            $user = User::where('role', 'pembeli')->findOrFail($this->editingUserId);
            $user->update([
                'name' => $this->edit_name,
                'nis' => $this->edit_nis ?: null,
            ]);

            $this->cancelEdit();
            session()->flash('success', 'Data siswa berhasil diperbarui.');
        } catch (QueryException $e) {
            $this->addError('edit_nis', 'NIS sudah digunakan oleh siswa lain.');
        }
    }

    public function deleteUser(int $userId): void
    {
        abort_unless(auth()->user()?->role === 'admin', 403);

        $user = User::where('role', 'pembeli')->withCount('orders')->findOrFail($userId);

        if ($user->orders_count > 0) {
            session()->flash('error', "{$user->name} sudah punya riwayat pesanan, jadi akunnya tidak bisa dihapus.");

            return;
        }

        $user->delete();

        if ($this->editingUserId === $userId) {
            $this->cancelEdit();
        }

        session()->flash('success', 'Akun siswa berhasil dihapus.');
    }

    public function resetPassword($userId)
    {
        abort_unless(auth()->user()?->role === 'admin', 403);

        $user = User::where('role', 'pembeli')->findOrFail($userId);
        $user->update([
            'password' => Hash::make('password'),
        ]);

        session()->flash('success', "Password siswa {$user->name} berhasil direset ke 'password'.");
    }

    public function importStudents()
    {
        abort_unless(auth()->user()?->role === 'admin', 403);

        $this->validate([
            'importFile' => 'required|file|mimes:xlsx,xls,csv|max:5120',
        ], [], ['importFile' => 'file Excel']);

        $import = new StudentsImport;
        Excel::import($import, $this->importFile);

        $this->importResult = [
            'created' => $import->created,
            'skipped' => $import->skipped,
        ];
        $this->reset('importFile');
    }

    public function downloadTemplate()
    {
        abort_unless(auth()->user()?->role === 'admin', 403);

        return Excel::download(new StudentTemplateExport, 'template-import-siswa.xlsx');
    }

    public function clearImportResult(): void
    {
        $this->importResult = null;
    }
}
