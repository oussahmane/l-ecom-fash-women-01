<?php

namespace App\Console\Commands;

use App\Enums\StaffRole;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class CreateAdminCommand extends Command
{
    protected $signature = 'app:create-admin
        {--name= : Display name}
        {--email= : Sign-in email}
        {--password= : Password, at least 12 characters}';

    protected $description = 'Create the first owner account';

    public function handle(): int
    {
        $this->laravel->make(RoleAndPermissionSeeder::class)->run();

        if (User::role(StaffRole::Owner->value)->exists()) {
            $this->error('An owner account already exists.');

            return self::FAILURE;
        }

        $name = $this->option('name') ?: $this->ask('Name');
        $email = $this->option('email') ?: $this->ask('Email');
        $password = $this->option('password') ?: $this->secret('Password');

        if ($this->option('password') === null && $this->input->isInteractive()) {
            $confirmation = $this->secret('Confirm password');

            if (! hash_equals((string) $password, (string) $confirmation)) {
                $this->error('The password confirmation does not match.');

                return self::FAILURE;
            }
        }

        $validator = Validator::make(
            ['name' => $name, 'email' => $email, 'password' => $password],
            [
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'email', 'max:255', 'unique:users,email'],
                'password' => ['required', 'string', Password::default()],
            ],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user = User::query()->create([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'locale' => 'fr',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $user->assignRole(StaffRole::Owner->value);

        $this->info('Owner account created for '.$user->email.'.');

        return self::SUCCESS;
    }
}
