<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

#[Signature('clinic:create-admin')]
#[Description('Create an administrator who can sign in at /admin')]
class CreateAdmin extends Command
{
    public function handle(): int
    {
        $account = [
            'name' => text('Name', required: true),
            'email' => text('Email', required: true),
            'password' => password('Password (12 characters or more)', required: true),
        ];

        $validator = Validator::make($account, [
            'name' => ['required', 'max:80'],
            'email' => ['required', 'email', 'ascii', 'max:255', 'unique:users'],
            'password' => ['required', 'max:72', Password::defaults()],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        User::create([...$account, 'role' => UserRole::Admin]);
        $this->info("{$account['email']} can now sign in at ".url('/admin'));

        return self::SUCCESS;
    }
}
