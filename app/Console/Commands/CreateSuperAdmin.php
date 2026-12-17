<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

class CreateSuperAdmin extends Command
{
    protected $signature = 'superadmin:create';

    protected $description = 'Membuat akun superadmin';

    public function handle(): int
    {
        $data = [
            'name' => $this->ask('Nama'),
            'email' => $this->ask('Email'),
            'password' => $this->secret('Password (minimal 10 karakter)'),
        ];
        $check = Validator::make($data, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'string', 'min:10'],
        ]);
        if ($check->fails()) {
            $this->error($check->errors()->first());

            return self::FAILURE;
        }

        (new User($data))->forceFill(['role' => Role::SUPERADMIN])->save();
        $this->info('Superadmin dibuat.');

        return self::SUCCESS;
    }
}
