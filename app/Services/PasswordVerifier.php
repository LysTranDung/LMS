<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Hash;

class PasswordVerifier
{
    public static function check(User $user, string $plainText): bool
    {
        $storedHash = $user->password_hash;

        if (! is_string($storedHash) || $storedHash === '') {
            return false;
        }

        if (str_starts_with($storedHash, '$2a$')) {
            if (! password_verify($plainText, $storedHash)) {
                return false;
            }

            $user->forceFill(['password_hash' => Hash::make($plainText)])->save();

            return true;
        }

        return Hash::check($plainText, $storedHash);
    }
}
