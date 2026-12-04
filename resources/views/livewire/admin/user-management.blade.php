<div class="space-y-6">
    <x-page-header title="Kelola Siswa"
        description="Akun siswa yang bisa memesan, beserta skor kreditnya. Skor di bawah 50 ditandai merah.">
        <x-slot:actions>
            <a href="#siswa-baru" class="link-button link-button-primary xl:hidden">Tambah siswa</a>
        </x-slot:actions>
    </x-page-header>

    <x-flash />
    <x-flash key="error" variant="danger" />

    <div class="grid grid-cols-1 items-start gap-8 xl:grid-cols-[1fr_18rem]">
        <section aria-labelledby="student-list-title" class="min-w-0">
            <div class="mb-3 flex flex-col gap-2 sm:flex-row sm:items-center">
                <label for="student-search" class="sr-only">Cari siswa</label>
                <input id="student-search" type="search" wire:model.live.debounce.300ms="search" placeholder="Cari nama, email, atau NIS" class="field sm:max-w-xs">
                <label for="student-sort" class="sr-only">Urutkan</label>
                <select id="student-sort" wire:model.live="sortBy" class="field sm:w-48">
                    <option value="name">Nama (A-Z)</option>
                    <option value="credit_score">Skor tertinggi</option>
                    <option value="created_at">Terbaru</option>
                </select>
            </div>
            <h2 id="student-list-title" class="mb-2 text-sm font-medium text-ink-faint">{{ $students->count() }} siswa</h2>

            @if ($students->isEmpty())
                <x-card variant="subtle" class="py-10 text-center">
                    <p class="text-sm text-ink-muted">{{ $search !== '' ? 'Tidak ada siswa yang cocok dengan pencarian.' : 'Belum ada siswa yang terdaftar.' }}</p>
                </x-card>
            @else
                <ul class="divide-y divide-line border-y border-line sm:hidden">
                    @foreach ($students as $student)
                        <li wire:key="student-m-{{ $student->id }}" class="py-3 {{ $editingUserId === $student->id ? 'bg-accent-soft' : '' }}">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="truncate font-medium text-ink">{{ $student->name }}</p>
                                    <p class="truncate text-xs text-ink-faint">{{ $student->email }} · NIS {{ $student->nis ?? '-' }}</p>
                                </div>
                                <x-badge :variant="$student->credit_score < 50 ? 'danger' : 'neutral'">Skor {{ $student->credit_score }}</x-badge>
                            </div>
                            <div class="mt-2 flex flex-wrap gap-1">
                                <x-button variant="secondary" size="sm" wire:click="editUser({{ $student->id }})" x-on:click="document.getElementById('siswa-baru').scrollIntoView({ behavior: 'smooth' })">Ubah</x-button>
                                <x-button variant="ghost" size="sm" wire:click="resetPassword({{ $student->id }})"
                                    wire:confirm="Reset password {{ $student->name }} menjadi 'password'?">Reset password</x-button>
                                <x-button variant="danger-ghost" size="sm" wire:click="deleteUser({{ $student->id }})"
                                    wire:confirm="Hapus akun {{ $student->name }}?">Hapus</x-button>
                            </div>
                        </li>
                    @endforeach
                </ul>

                <div class="hidden overflow-x-auto border-y border-line sm:block">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Nama</th>
                                <th class="hidden sm:table-cell">NIS</th>
                                <th class="text-right">Skor</th>
                                <th><span class="sr-only">Aksi</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($students as $student)
                                <tr wire:key="student-{{ $student->id }}" class="{{ $editingUserId === $student->id ? 'bg-accent-soft' : '' }}">
                                    <td>
                                        <div class="font-medium text-ink">{{ $student->name }}</div>
                                        <div class="text-xs text-ink-faint">{{ $student->email }}</div>
                                    </td>
                                    <td class="hidden text-ink-muted tabular-nums sm:table-cell">{{ $student->nis ?? '-' }}</td>
                                    <td class="text-right">
                                        @if ($student->credit_score < 50)
                                            <x-badge variant="danger">{{ $student->credit_score }}</x-badge>
                                        @else
                                            <span class="font-medium text-ink tabular-nums">{{ $student->credit_score }}</span>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap text-right">
                                        <x-button variant="ghost" size="sm" wire:click="editUser({{ $student->id }})">Ubah</x-button>
                                        <x-button variant="ghost" size="sm" wire:click="resetPassword({{ $student->id }})"
                                            wire:confirm="Reset password {{ $student->name }} menjadi 'password'?">
                                            Reset password
                                        </x-button>
                                        <x-button variant="danger-ghost" size="sm" wire:click="deleteUser({{ $student->id }})"
                                            wire:confirm="Hapus akun {{ $student->name }}?">
                                            Hapus
                                        </x-button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <div id="siswa-baru" class="max-w-xl scroll-mt-20 xl:max-w-none">
            @if ($editingUserId)
                <x-card>
                    <h2 class="mb-4 font-semibold text-ink">Ubah data siswa</h2>
                    <form wire:submit="updateUser" class="space-y-4">
                        <div>
                            <label for="edit-name" class="field-label">Nama</label>
                            <input id="edit-name" type="text" wire:model="edit_name" class="field">
                            @error('edit_name') <span class="field-error">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label for="edit-nis" class="field-label">NIS</label>
                            <input id="edit-nis" type="text" wire:model="edit_nis" class="field tabular-nums">
                            @error('edit_nis') <span class="field-error">{{ $message }}</span> @enderror
                        </div>
                        <div class="flex gap-2">
                            <x-button type="submit" class="flex-1">Simpan</x-button>
                            <x-button variant="secondary" wire:click="cancelEdit">Batal</x-button>
                        </div>
                    </form>
                </x-card>
            @else
                <x-card>
                    <h2 class="font-semibold text-ink">Siswa baru</h2>
                    <p class="mt-0.5 text-xs text-ink-faint">Password awal: <code class="rounded bg-surface-hover px-1">password</code></p>

                    <form wire:submit="createUser" class="mt-4 space-y-4">
                        <div>
                            <label for="new-name" class="field-label">Nama lengkap</label>
                            <input id="new-name" type="text" wire:model="name" class="field">
                            @error('name') <span class="field-error">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label for="new-email" class="field-label">Email</label>
                            <input id="new-email" type="email" wire:model="email" class="field">
                            @error('email') <span class="field-error">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label for="new-nis" class="field-label">NIS <span class="font-normal text-ink-faint">(opsional)</span></label>
                            <input id="new-nis" type="text" wire:model="nis" class="field tabular-nums">
                            @error('nis') <span class="field-error">{{ $message }}</span> @enderror
                        </div>
                        <x-button type="submit" class="w-full">Tambah siswa</x-button>
                    </form>
                </x-card>
            @endif

            <x-card variant="subtle" class="mt-6" id="import-siswa">
                <h2 class="font-semibold text-ink">Import dari Excel</h2>
                <p class="mt-0.5 text-xs text-ink-faint">Satu baris satu siswa, kolom <code class="rounded bg-surface-hover px-1">nama</code>, <code class="rounded bg-surface-hover px-1">email</code>, <code class="rounded bg-surface-hover px-1">nis</code>. Password awal semuanya <code class="rounded bg-surface-hover px-1">password</code>.</p>
                <button type="button" wire:click="downloadTemplate" class="mt-2 text-xs font-medium text-accent hover:underline">Unduh template</button>

                <form wire:submit="importStudents" class="mt-4 space-y-3">
                    <div>
                        <label for="import-file" class="field-label">File (.xlsx, .xls, .csv)</label>
                        <input id="import-file" type="file" wire:model="importFile" accept=".xlsx,.xls,.csv"
                            class="w-full text-sm text-ink-muted file:mr-3 file:rounded-md file:border file:border-line-strong file:bg-surface file:px-3 file:py-1.5 file:text-sm file:font-medium file:text-ink hover:file:bg-surface-hover">
                        @error('importFile') <span class="field-error">{{ $message }}</span> @enderror
                    </div>
                    <x-button variant="secondary" type="submit" class="w-full" wire:loading.attr="disabled" wire:target="importFile,importStudents">
                        <span wire:loading.remove wire:target="importStudents">Import siswa</span>
                        <span wire:loading wire:target="importStudents">Mengimpor...</span>
                    </x-button>
                </form>

                @if ($importResult)
                    <div class="mt-4 border-t border-line pt-4 text-sm" role="status">
                        <p class="font-medium {{ $importResult['created'] > 0 ? 'text-success' : 'text-ink' }}">{{ $importResult['created'] }} siswa ditambahkan.</p>
                        @if (count($importResult['skipped']) > 0)
                            <p class="mt-1 text-ink-muted">{{ count($importResult['skipped']) }} baris dilewati:</p>
                            <ul class="mt-1 max-h-40 space-y-0.5 overflow-y-auto text-xs text-ink-faint">
                                @foreach ($importResult['skipped'] as $skip)
                                    <li><span class="tabular-nums">Baris {{ $skip['line'] }}</span>: {{ $skip['reason'] }}</li>
                                @endforeach
                            </ul>
                        @endif
                        <button type="button" wire:click="clearImportResult" class="mt-2 text-xs text-ink-faint hover:text-ink hover:underline">Tutup</button>
                    </div>
                @endif
            </x-card>
        </div>
    </div>
</div>
