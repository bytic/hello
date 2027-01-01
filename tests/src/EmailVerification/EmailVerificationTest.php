<?php

declare(strict_types=1);

namespace ByTIC\Hello\Tests\EmailVerification;

use ByTIC\Hello\EmailVerification\EmailVerification;
use ByTIC\Hello\EmailVerification\MetadataColumn;
use ByTIC\Hello\Tests\AbstractTest;
use ByTIC\Hello\Tests\Fixtures\Models\Users\User;
use ByTIC\Hello\Utility\ConfigHelper;
use Nip\Config\Config;
use PHPUnit\Framework\Attributes\DataProvider;

class EmailVerificationTest extends AbstractTest
{
    public function testItIsOffUntilTheApplicationWantsIt(): void
    {
        $user = $this->user(['metadata' => '{"emailValidated":false}']);

        self::assertFalse(EmailVerification::isEnabled());
        self::assertFalse($user->needsEmailValidation());
        self::assertFalse($user->isBlockedByEmailValidation());
    }

    public function testOnlyTheModeRequiredRefusesTheSignIn(): void
    {
        $user = $this->user(['metadata' => '{"emailValidated":false}']);

        $this->mode('reminder');
        self::assertTrue($user->needsEmailValidation());
        self::assertFalse($user->isBlockedByEmailValidation());

        $this->mode('required');
        self::assertTrue($user->isBlockedByEmailValidation());
        $user->doAuthentication();
        self::assertFalse((bool) $user->authenticated());
    }

    public function testUnknownMode(): void
    {
        $this->mode('on');
        $this->expectExceptionMessage('"off", "reminder" or "required"');
        EmailVerification::mode();
    }

    #[DataProvider('usersWithNothingToConfirm')]
    public function testUsersFromBeforeAreNotLockedOut(?string $metadata): void
    {
        $this->mode('required');
        self::assertFalse($this->user(['metadata' => $metadata])->needsEmailValidation());
    }

    public static function usersWithNothingToConfirm(): array
    {
        return [[null], ['{}'], ['{"other":1}'], ['{"emailValidated":true,"emailValidationCode":null}']];
    }

    public function testALinkConfirmsOnlyItsUserAndAddressOnce(): void
    {
        $this->mode('required');
        $code = str_repeat('a', 64);
        $user = $this->user([
            'metadata' => json_encode([
                'other' => 1,
                'emailValidated' => false,
                'emailValidationCode' => (time() + 60) . '.' . hash('sha256', $code . '|jane@example.com'),
            ]),
        ]);
        $users = new class ($user) {
            public function __construct(private User $user)
            {
            }

            public function findOne($id): ?User
            {
                return '7' === (string) $id ? $this->user : null;
            }
        };

        self::assertSame($user, EmailVerification::findUser($users, '7.' . $code));
        self::assertNull(EmailVerification::findUser($users, '8.' . $code));
        self::assertNull(EmailVerification::findUser($users, '7.' . str_repeat('b', 64)));
        self::assertNull(EmailVerification::findUser($users, ['7.' . $code]));

        $user->email = 'other@example.com';
        self::assertNull(EmailVerification::findUser($users, '7.' . $code));
        $user->email = 'Jane@example.com';
        self::assertSame($user, EmailVerification::findUser($users, '7.' . $code));

        EmailVerification::markValidated($user);
        self::assertNull(EmailVerification::findUser($users, '7.' . $code));
        self::assertSame(
            '{"other":1,"emailValidated":true,"emailValidationCode":null}',
            $user->toArray()['metadata']
        );
    }

    public function testAnExpiredLink(): void
    {
        $code = str_repeat('a', 64);
        $user = $this->user(['metadata' => json_encode([
            'emailValidated' => false,
            'emailValidationCode' => (time() - 1) . '.' . hash('sha256', $code . '|jane@example.com'),
        ])]);
        $users = \Mockery::mock();
        $users->shouldReceive('findOne')->andReturn($user);

        self::assertNull(EmailVerification::findUser($users, '7.' . $code));
    }

    /**
     * Such as one from Google. The address in the form can be another one.
     */
    public function testATrustedAddressNeedsNoLink(): void
    {
        $this->mode('required');
        $user = $this->user(['metadata' => '{"emailValidated":false}']);

        $user->trustEmail('other@example.com');
        $user->doAuthentication();
        self::assertFalse($user->hasValidatedEmail());

        $user->trustEmail('Jane@example.com');
        try {
            $user->doAuthentication();
        } catch (\Throwable) {
            // There are no keys here to sign the user in
        }
        self::assertTrue($user->hasValidatedEmail());
    }

    #[DataProvider('servers')]
    public function testServersWithADefaultForJson(string $version, bool $expected): void
    {
        self::assertSame($expected, MetadataColumn::hasJsonDefault($version));
    }

    public static function servers(): array
    {
        return [
            ['5.7.44-log', false],
            ['8.0.12', false],
            ['8.0.36-0ubuntu0.22.04.1', true],
            ['10.1.48-MariaDB', false],
            ['11.4.2-MariaDB-log', true],
            ['5.5.5-10.6.12-MariaDB', true],
        ];
    }

    private function user(array $data): User
    {
        return new User($data + ['id' => 7, 'email' => 'jane@example.com']);
    }

    private function mode(string $mode): void
    {
        ConfigHelper::setConfig(new Config(['hello' => ['email_verification' => ['mode' => $mode]]]));
    }
}
