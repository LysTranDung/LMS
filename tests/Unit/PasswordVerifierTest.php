<?php

namespace Tests\Unit;

use App\Models\User;
use App\Services\PasswordVerifier;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PasswordVerifierTest extends TestCase
{
    public function test_returns_false_when_stored_hash_is_missing_or_invalid(): void
    {
        Hash::shouldReceive('check')->never();
        Hash::shouldReceive('make')->never();

        foreach ([null, '', 123] as $hash) {
            $user = new User;
            $user->password_hash = $hash;

            self::assertFalse(PasswordVerifier::check($user, 'password'));
        }
    }

    #[DataProvider('currentHashCases')]
    public function test_checks_current_hashes_with_laravel_hasher(bool $passwordIsValid): void
    {
        $user = new User;
        $user->password_hash = 'current-hash';

        Hash::shouldReceive('check')
            ->once()
            ->with('correct-password', 'current-hash')
            ->andReturn($passwordIsValid);

        self::assertSame($passwordIsValid, PasswordVerifier::check($user, 'correct-password'));
    }

    public static function currentHashCases(): array
    {
        return [
            'valid password' => [true],
            'invalid password' => [false],
        ];
    }

    public function test_rejects_incorrect_password_for_legacy_bcrypt_hash(): void
    {
        $user = new User;
        $user->password_hash = $this->legacyBcryptHash('correct-password');

        Hash::shouldReceive('make')->never();

        self::assertFalse(PasswordVerifier::check($user, 'incorrect-password'));
    }

    public function test_rehashes_a_valid_legacy_bcrypt_password(): void
    {
        $user = new class extends User
        {
            public bool $saved = false;

            public function save(array $options = []): bool
            {
                $this->saved = true;

                return true;
            }
        };
        $user->password_hash = $this->legacyBcryptHash('correct-password');

        Hash::shouldReceive('make')
            ->once()
            ->with('correct-password')
            ->andReturn('current-hash');

        self::assertTrue(PasswordVerifier::check($user, 'correct-password'));
        self::assertSame('current-hash', $user->password_hash);
        self::assertTrue($user->saved);
    }

    private function legacyBcryptHash(string $plainText): string
    {
        $hash = password_hash($plainText, PASSWORD_BCRYPT);

        return '$2a$'.substr($hash, 4);
    }
}
