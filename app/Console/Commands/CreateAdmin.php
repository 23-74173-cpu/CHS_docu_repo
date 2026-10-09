<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Support\Facades\Validator;

class CreateAdmin extends Command
{
    protected $signature = 'admin:create {email : Administrator email address} {--name= : Display name} {--password= : Password (prompted securely when omitted)}';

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

        $password = $this->option('password') ?: $this->secret('Password (min 8 characters)');
        $pwValidator = Validator::make(['password' => $password], ['password' => ['required', 'string', Password::min(8)]]);
        if ($pwValidator->fails()) {
            $this->error($pwValidator->errors()->first());
            return self::FAILURE;
        }

        $user = new User();
        $user->name = $this->option('name') ?: 'Administrator';
        $user->email = $email;
        $user->password = Hash::make($password);
        $user->role = User::ROLE_ADMIN;
        $user->save();

        $this->info("Administrator {$email} created.");
        return self::SUCCESS;
    }
}
