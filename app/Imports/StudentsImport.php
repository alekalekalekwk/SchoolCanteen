<?php

namespace App\Imports;

use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class StudentsImport implements ToCollection, WithHeadingRow
{
    public int $created = 0;

    public array $skipped = [];

    public function collection(Collection $rows): void
    {
        $existingEmails = User::pluck('email')->map(fn ($email) => strtolower($email))->flip();
        $existingNis = User::whereNotNull('nis')->pluck('nis')->flip();
        $password = Hash::make('password');
        $newStudents = [];

        foreach ($rows as $index => $row) {
            $line = $index + 2;
            $name = trim((string) ($row['nama'] ?? $row['name'] ?? ''));
            $email = strtolower(trim((string) ($row['email'] ?? '')));
            $nis = trim((string) ($row['nis'] ?? ''));

            if ($name === '' && $email === '' && $nis === '') {
                continue;
            }

            $validator = Validator::make(
                ['nama' => $name, 'email' => $email, 'nis' => $nis],
                ['nama' => 'required|max:255', 'email' => 'required|email|max:255', 'nis' => 'nullable|max:50'],
            );

            if ($validator->fails()) {
                $this->skip($line, $validator->errors()->first());

                continue;
            }

            if ($existingEmails->has($email)) {
                $this->skip($line, "Email {$email} sudah terdaftar.");

                continue;
            }

            if ($nis !== '' && $existingNis->has($nis)) {
                $this->skip($line, "NIS {$nis} sudah terdaftar.");

                continue;
            }

            $existingEmails->put($email, true);
            if ($nis !== '') {
                $existingNis->put($nis, true);
            }

            $newStudents[] = [
                'name' => $name,
                'email' => $email,
                'nis' => $nis !== '' ? $nis : null,
                'password' => $password,
                'role' => 'pembeli',
                'credit_score' => 100,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        DB::transaction(function () use ($newStudents) {
            foreach (array_chunk($newStudents, 500) as $chunk) {
                User::insert($chunk);
            }
        });

        $this->created = count($newStudents);
    }

    private function skip(int $line, string $reason): void
    {
        $this->skipped[] = ['line' => $line, 'reason' => $reason];
    }
}
