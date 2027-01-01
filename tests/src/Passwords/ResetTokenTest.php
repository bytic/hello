<?php

declare(strict_types=1);

namespace ByTIC\Hello\Tests\Passwords;

use ByTIC\Hello\Passwords\PasswordRecovery;
use ByTIC\Hello\Passwords\ResetToken;
use ByTIC\Hello\Tests\AbstractTest;
use ByTIC\Hello\Tests\Fixtures\Models\Users\User;
use ByTIC\Hello\Tests\Fixtures\Models\Users\Users;
use ByTIC\Hello\Utility\ConfigHelper;
use Nip\Config\Config;

class ResetTokenTest extends AbstractTest
{
    protected function setUp(): void
    {
        parent::setUp();
        $_ENV['APP_SECRET'] = 'secret';
    }

    public function tearDown(): void
    {
        unset($_ENV['APP_SECRET']);
        parent::tearDown();
    }

    public function testFindsTheUserUntilThePasswordChanges(): void
    {
        $user = $this->user();
        $token = ResetToken::create($user);
        self::assertSame($user, ResetToken::findUser($user->getManager(), $token));

        $user->password = 'another hash';
        self::assertNull(ResetToken::findUser($user->getManager(), $token));
    }

    public function testStopsWithAnotherEmailOrSecret(): void
    {
        $user = $this->user();
        $token = ResetToken::create($user);

        $user->email = 'new@example.com';
        self::assertNull(ResetToken::findUser($user->getManager(), $token));
        $user->email = 'ana@example.com';
        self::assertNotNull(ResetToken::findUser($user->getManager(), $token));
        $_ENV['APP_SECRET'] = 'other';
        self::assertNull(ResetToken::findUser($user->getManager(), $token));
    }

    public function testRefusesChangedAndExpiredTokens(): void
    {
        $user = $this->user();
        [$id, $expires, $signature] = explode('.', ResetToken::create($user));
        foreach ([null, '', ['x'], 'x', "$id." . ($expires + 1) . ".$signature", "8.$expires.$signature", "$id.$expires.$signature\n"] as $wrong) {
            self::assertNull(ResetToken::findUser($user->getManager(), $wrong));
        }

        ConfigHelper::setConfig(new Config(['hello' => ['password_recovery' => ['expires' => -1]]]));
        self::assertNull(ResetToken::findUser($user->getManager(), ResetToken::create($user)));
    }

    public function testNeedsASecret(): void
    {
        $_ENV['APP_SECRET'] = '';
        $this->expectException(\LogicException::class);
        ResetToken::create($this->user());
    }

    public function testMethodOfRecovery(): void
    {
        self::assertFalse(PasswordRecovery::usesLink());
        ConfigHelper::setConfig(new Config(['hello' => ['password_recovery' => ['method' => 'link']]]));
        self::assertTrue(PasswordRecovery::usesLink());
        ConfigHelper::setConfig(new Config(['hello' => ['password_recovery' => ['method' => 'Link ']]]));
        $this->expectException(\InvalidArgumentException::class);
        PasswordRecovery::usesLink();
    }

    public function testLinkNeedsTheAddressOfTheApplication(): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('app.url');
        PasswordRecovery::url($this->user());
    }

    private function user(): User
    {
        $user = new User();
        $user->writeData(['id' => 7, 'email' => 'ana@example.com', 'password' => 'hash']);
        $users = new class ($user) extends Users {
            public function __construct(private $user)
            {
            }

            public function findOne($primary)
            {
                return $this->user;
            }
        };
        $user->setManager($users);

        return $user;
    }
}
