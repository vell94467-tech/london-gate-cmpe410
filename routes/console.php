<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use App\Models\User;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('app:create-admin {username=admin} {--name=Administrator} {--generate-password}', function () {
    $username = trim($this->argument('username'));
    $name = trim($this->option('name'));
    if ($username === '' || strlen($username) > 50 || $name === '' || strlen($name) > 100) {
        $this->error('Provide a username of 1–50 characters and a name of 1–100 characters.');
        return 1;
    }
    if (User::where('username', $username)->exists()) {
        $this->error('That username already exists. Its password and role were left unchanged.');
        return 1;
    }
    $password = $this->option('generate-password') ? Str::random(18) : $this->secret('New administrator password (at least 12 characters)');
    if (!is_string($password) || strlen($password) < 12) {
        $this->error('The password must contain at least 12 characters.');
        return 1;
    }
    $attributes = ['username' => $username, 'password' => Hash::make($password), 'full_name' => $name, 'role' => 'admin'];
    if (\Illuminate\Support\Facades\Schema::hasColumn('users','accounting_role')) $attributes['accounting_role'] = 'super_admin';
    User::create($attributes);
    $this->info('Administrator created: '.$username);
    if ($this->option('generate-password')) $this->line('Generated password: '.$password);
    return 0;
})->purpose('Create an administrator without replacing an existing account');
