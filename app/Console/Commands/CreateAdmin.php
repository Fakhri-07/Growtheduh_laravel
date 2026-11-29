<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

/** Creates (or promotes) an admin account for the /admin panel. */
class CreateAdmin extends Command
{
    protected $signature = 'admin:create {email?} {--name=Admin GROWTHEDUH} {--password=}';

    protected $description = 'Create an admin account for the GROWTHEDUH admin panel';

    public function handle(): int
    {
        $email = $this->argument('email') ?: $this->ask('Email admin');
        $password = $this->option('password') ?: $this->secret('Kata sandi (min. 10 karakter)');

        $validator = Validator::make(compact('email', 'password'), [
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:10'],
        ]);
        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        // role / is_admin / is_active are not mass assignable, so set them explicitly.
        $user = User::query()->firstOrNew(['email' => $email]);
        $user->forceFill([
            'name' => $this->option('name'),
            'password' => $password,
            'role' => Role::Admin,
            'is_admin' => true,
            'is_active' => true,
        ])->save();

        $this->info("Admin siap: {$user->email}. Masuk di ".url('/admin'));

        return self::SUCCESS;
    }
}
