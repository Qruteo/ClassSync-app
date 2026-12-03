<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class CreateSuperAdmin extends Command
{
    protected $signature = 'app:superadmin:create';

    protected $description = 'Create or promote an account to superadmin.';

    public function handle(): int
    {
        $email = strtolower(trim((string) $this->ask('Superadmin email')));

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->components->error('Enter a valid email address.');

            return self::FAILURE;
        }

        $existingUser = User::query()->where('email', $email)->first();
        $name = $existingUser?->name;

        if (! $existingUser) {
            $name = trim((string) $this->ask('Superadmin name'));

            if ($name === '' || strlen($name) > 255) {
                $this->components->error('Enter a name of at most 255 characters.');

                return self::FAILURE;
            }
        }

        $password = $this->secret('Password for confirmation (8-72 characters)');
        $confirmation = $this->secret('Confirm password');

        if (! is_string($password) || strlen($password) < 8 || strlen($password) > 72 || ! hash_equals($password, (string) $confirmation)) {
            $this->components->error('Passwords must match and contain between 8 and 72 characters.');

            return self::FAILURE;
        }

        $action = $existingUser ? "Promote {$email}" : "Create superadmin {$email}";

        if (! $this->confirm("{$action} with access across all schools?", false)) {
            $this->components->warn('No changes were made.');

            return self::SUCCESS;
        }

        DB::transaction(function () use ($email, $name, $password): void {
            $user = User::query()
                ->where('email', $email)
                ->lockForUpdate()
                ->first();

            $user ??= new User;

            $user->forceFill([
                'name' => $name,
                'email' => $email,
                'role' => 'superadmin',
                'school_id' => null,
                'password' => Hash::make($password),
            ]);

            $user->save();
        });

        $this->components->info("Superadmin account configured for {$email}. The password was not displayed.");

        return self::SUCCESS;
    }
}
