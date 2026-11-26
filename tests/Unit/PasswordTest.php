<?php

declare(strict_types=1);

namespace WkStats\Tests\Unit;

use PHPUnit\Framework\TestCase;
use WkStats\Password;

final class PasswordTest extends TestCase
{
    public function testHashVerifiesAndUsesCurrentParameters(): void
    {
        $hash = Password::hash('geheim123');
        $this->assertTrue(password_verify('geheim123', $hash));
        $this->assertFalse(password_verify('falsch', $hash));
        $this->assertFalse(Password::needsRehash($hash));
    }

    public function testOldHashesNeedRehash(): void
    {
        $this->assertTrue(Password::needsRehash(password_hash('x', PASSWORD_BCRYPT)));
    }
}
