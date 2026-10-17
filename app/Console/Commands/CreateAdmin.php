<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\PasswordPolicy;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class CreateAdmin extends Command
{
    protected $signature = 'admin:create {email : Administrator email address} {--name= : Display name} {--password= : Password (prompted securely when omitted)} {--admin-role= : adviser or executive} {--admin-position= : president, vp_internal, or vp_external}';

    protected $description = 'Provision an administrator account (no default credentials exist)';

    public function handle(): int
    {
        $email = $this->argument('email');

        $validator = Validator::make(
            ['email' => $email, 'name' => $this->option('name') ?? 'Administrator'],
            ['email' => ['required', 'email', 'max:255'], 'name' => ['required', 'string', 'max:120']]
        );
        if ($validator->fails()) {
            $this->error($validator->errors()->first());

            return self::FAILURE;
        }

        if (User::where('email', $email)->exists()) {
            $this->error('An account with that email already exists.');

            return self::FAILURE;
        }

        $password = $this->option('password') ?: $this->secret('Password (minimum 12 characters)');
        $pwValidator = Validator::make(['password' => $password], ['password' => ['required', 'string', PasswordPolicy::rule()]]);
        if ($pwValidator->fails()) {
            $this->error($pwValidator->errors()->first());

            return self::FAILURE;
        }

        $adminRole = $this->option('admin-role');
        $adminPosition = $this->option('admin-position');
        $roleValidator = Validator::make(
            ['admin_role' => $adminRole, 'admin_position' => $adminPosition],
            [
                'admin_role' => ['nullable', 'in:'.User::ADMIN_ROLE_ADVISER.','.User::ADMIN_ROLE_EXECUTIVE],
                'admin_position' => ['nullable', 'in:'.User::ADMIN_POSITION_PRESIDENT.','.User::ADMIN_POSITION_VP_INTERNAL.','.User::ADMIN_POSITION_VP_EXTERNAL],
            ],
        );
        if ($roleValidator->fails()) {
            $this->error($roleValidator->errors()->first());

            return self::FAILURE;
        }

        if (($adminRole === User::ADMIN_ROLE_ADVISER && $adminPosition !== null)
            || ($adminRole === User::ADMIN_ROLE_EXECUTIVE && $adminPosition === null)
            || ($adminRole === null && $adminPosition !== null)) {
            $this->error('Adviser accounts cannot have an executive position; executive accounts require one.');

            return self::FAILURE;
        }

        if ($adminRole === User::ADMIN_ROLE_ADVISER && User::where('admin_role', User::ADMIN_ROLE_ADVISER)->exists()) {
            $this->error('An Adviser Super Admin already exists.');

            return self::FAILURE;
        }

        if ($adminRole === User::ADMIN_ROLE_EXECUTIVE && User::where('admin_role', User::ADMIN_ROLE_EXECUTIVE)->where('admin_position', $adminPosition)->exists()) {
            $this->error('An executive account already exists for that position.');

            return self::FAILURE;
        }

        $user = new User;
        $user->name = $this->option('name') ?: 'Administrator';
        $user->email = $email;
        $user->password = Hash::make($password);
        $user->role = User::ROLE_ADMIN;
        $user->admin_role = $adminRole;
        $user->admin_position = $adminPosition;
        $user->save();

        $this->info("Administrator {$email} created.");

        return self::SUCCESS;
    }
}
