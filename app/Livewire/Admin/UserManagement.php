<?php

namespace App\Livewire\Admin;

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Hash;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class UserManagement extends Component
{
    // Form fields
    public $name = '';

    public $email = '';

    public $nis = '';

    // Edit mode
    public $editingUserId = null;

    public $edit_name = '';

    public $edit_nis = '';

    // Filter & urutan
    public string $search = '';

    public string $sortBy = 'name';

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

        // Hanya akun siswa yang boleh direset dari halaman ini.
        $user = User::where('role', 'pembeli')->findOrFail($userId);
        $user->update([
            'password' => Hash::make('password'),
        ]);

        session()->flash('success', "Password siswa {$user->name} berhasil direset ke 'password'.");
    }
}
