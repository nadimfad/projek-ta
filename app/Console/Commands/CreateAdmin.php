<?php

namespace App\Console\Commands;

use App\Models\Admin;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class CreateAdmin extends Command
{
    protected $signature = 'sigap:create-admin';

    protected $description = 'Buat akun administrator SIGAP baru melalui terminal interaktif';

    public function handle(): int
    {
        if (! $this->input->isInteractive()) {
            $this->error('Gunakan terminal interaktif untuk membuat administrator.');

            return self::FAILURE;
        }

        $username = trim((string) $this->ask('Username (juga nama tampilan admin)'));
        $email = trim((string) $this->ask('Email admin'));
        $validator = Validator::make(compact('username', 'email'), [
            'username' => ['required', 'string', 'max:255', 'regex:/^[a-zA-Z0-9._-]+$/', 'unique:users,username', 'unique:admins,username_admin', 'unique:dosens,nip'],
            'email' => ['required', 'email', 'max:255', 'unique:admins,email', 'unique:dosens,email'],
        ], [
            'required' => ':attribute wajib diisi.',
            'username.regex' => 'Gunakan huruf, angka, titik, garis bawah, atau tanda hubung untuk username.',
            'email.email' => 'Alamat email tidak valid.',
            'unique' => ':attribute sudah digunakan. Tidak ada akun yang diubah.',
        ]);

        if ($validator->fails()) {
            $this->error($validator->errors()->first());

            return self::FAILURE;
        }

        $password = (string) $this->secret('Password (minimal 12 karakter)', false);
        if (mb_strlen($password) < 12 || strlen($password) > 72) {
            $this->error('Password harus minimal 12 karakter dan maksimal 72 byte.');

            return self::FAILURE;
        }
        if ($password !== $this->secret('Konfirmasi password', false)) {
            $this->error('Konfirmasi password tidak cocok. Akun tidak dibuat.');

            return self::FAILURE;
        }

        $hash = Hash::make($password);
        unset($password);
        try {
            DB::transaction(function () use ($username, $email, $hash) {
                User::create(['username' => $username, 'password' => $hash, 'role' => 'admin']);
                Admin::create(['username_admin' => $username, 'email' => $email, 'password' => $hash]);
            });
        } catch (UniqueConstraintViolationException) {
            $this->error('Username atau email sudah digunakan. Tidak ada akun yang diubah.');

            return self::FAILURE;
        }

        $this->info('Administrator berhasil dibuat. Gunakan username untuk login ke SIGAP.');

        return self::SUCCESS;
    }
}
