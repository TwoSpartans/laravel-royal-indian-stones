<?php

namespace App\Support;

use App\Models\User;

class AdminAccount
{
    public static function sync(): bool
    {
        $email = config('admin.email');
        $password = config('admin.password');
        if (! is_string($email) || $email === '' || ! is_string($password) || $password === '') {
            return false;
        }

        $user = User::query()->firstOrNew(['email' => $email]);
        $user->forceFill([
            'name' => 'Site admin',
            'password' => $password,
            'is_site_admin' => true,
        ])->save();

        return true;
    }
}
