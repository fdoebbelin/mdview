<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class DocsUser extends Command
{
    protected $signature = 'docs:user
        {email : E-mail address (login)}
        {--name= : Display name}
        {--admin : Grant admin rights}
        {--no-admin : Revoke admin rights}
        {--password= : Password (asked interactively if omitted)}';

    protected $description = 'Create a user or update name, password and admin flag';

    public function handle(): int
    {
        $email = mb_strtolower($this->argument('email'));
        $user = User::firstWhere('email', $email);

        $password = $this->option('password');
        if ($password === null && ($user === null || $this->confirm('Set a new password?', false))) {
            $password = $this->secret('Password');
        }

        $validator = Validator::make(
            ['email' => $email, 'password' => $password],
            ['email' => ['required', 'email'], 'password' => [$user ? 'nullable' : 'required', Password::min(10)]],
        );
        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user ??= new User(['email' => $email]);
        $user->name = $this->option('name') ?: ($user->name ?? strstr($email, '@', true));
        if ($password) {
            $user->password = $password; // hashed by the model cast
        }
        if ($this->option('admin')) {
            $user->is_admin = true;
        }
        if ($this->option('no-admin')) {
            $user->is_admin = false;
        }

        $created = ! $user->exists;
        $user->save();

        $this->info(($created ? 'Created' : 'Updated')." {$user->email}".($user->is_admin ? ' (admin)' : ''));

        return self::SUCCESS;
    }
}
