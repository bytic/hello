<?php

declare(strict_types=1);

namespace ByTIC\Hello\Tests\EmailVerification;

use ByTIC\DataObjects\Casts\Metadata\AsMetadataObject;
use ByTIC\Hello\EmailVerification\EmailVerification;
use ByTIC\Hello\HelloServiceProvider;
use ByTIC\Hello\Models\Users\UserMetadata;
use ByTIC\Hello\Tests\AbstractTest;
use ByTIC\Hello\Tests\Fixtures\Models\Users\User;
use ByTIC\Hello\Tests\Fixtures\Models\Users\UserMetadataOfTheApp;
use ByTIC\Hello\Utility\ConfigHelper;
use Nip\Config\Config;
use Nip\Container\Container;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\EventDispatcher\EventDispatcher;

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

    public function testTheMetadataIsAnObjectOfHello(): void
    {
        $user = $this->user(['metadata' => '{"other":1}']);

        self::assertInstanceOf(UserMetadata::class, $user->metadata);
        $user->metadata->setEmailValidated(false)->setEmailValidationCode('1.a');
        self::assertFalse($user->hasValidatedEmail());
        self::assertSame(
            '{"other":1,"emailValidated":false,"emailValidationCode":"1.a"}',
            $user->getAttributes()['metadata']
        );
    }

    /**
     * The application can add methods.
     */
    public function testAMetadataClassOfTheApplication(): void
    {
        $user = new User();
        $user->addCast('metadata', AsMetadataObject::class . ':json,' . UserMetadataOfTheApp::class);
        $user->writeData(['id' => 7, 'metadata' => '{"newsletter":true}']);

        EmailVerification::markValidated($user);
        self::assertTrue($user->metadata->wantsNewsletter());
        self::assertTrue($user->metadata->get('emailValidated'));
    }

    /**
     * The application can have a cast of its own for the column.
     */
    #[DataProvider('casts')]
    public function testACastOfTheApplication(string $cast): void
    {
        $user = new User();
        $user->addCast('metadata', $cast);
        $user->writeData(['id' => 7, 'email' => 'jane@example.com', 'metadata' => '{"other":1,"emailValidated":false}']);

        self::assertFalse($user->hasValidatedEmail());
        EmailVerification::markValidated($user);
        self::assertTrue($user->hasValidatedEmail());
        self::assertEquals(
            ['other' => 1, 'emailValidated' => true, 'emailValidationCode' => null],
            json_decode($user->getAttributes()['metadata'], true)
        );

        $empty = new User();
        $empty->addCast('metadata', $cast);
        self::assertTrue($empty->hasValidatedEmail());
        EmailVerification::markValidated($empty);
        self::assertTrue($empty->hasValidatedEmail());
    }

    public static function casts(): array
    {
        return [['array'], ['json'], ['object'], ['string'], [AsMetadataObject::class . ':json']];
    }

    /**
     * Without the service "events", bytic/auth signs users in with a dispatcher of its own.
     */
    public function testTheSignInIsCheckedWithoutTheServiceEvents(): void
    {
        $own = new EventDispatcher();
        $auth = \Mockery::mock();
        $auth->shouldReceive('eventDispatcher')->andReturn($own);
        $container = new Container();
        $container->set('auth', $auth);
        $provider = new HelloServiceProvider();
        $provider->setContainer($container);
        $dispatcher = new \ReflectionMethod($provider, 'authEventDispatcher');

        self::assertSame($own, $dispatcher->invoke($provider));

        $events = new EventDispatcher();
        $container->set('events', $events);
        self::assertSame($events, $dispatcher->invoke($provider));
    }

    #[DataProvider('usersWithNothingToConfirm')]
    public function testTheGraceIsForUsersWhoWereNeverAsked(?string $metadata): void
    {
        $user = $this->user(['metadata' => $metadata]);
        $asked = str_contains((string) $metadata, 'emailValidated');

        $this->mode('required');
        self::assertFalse(EmailVerification::startsGraceFor($user));
        $this->mode('reminder', ['grace' => 864000]);
        self::assertFalse(EmailVerification::startsGraceFor($user));
        $this->mode('required', ['grace' => 864000]);
        self::assertSame(!$asked, EmailVerification::startsGraceFor($user));
        self::assertFalse($user->isBlockedByEmailValidation());
    }

    public function testTheSignInIsRefusedAfterTheDeadline(): void
    {
        $this->mode('required', ['grace' => 864000]);
        $user = fn (?int $deadline) => $this->user(['metadata' => json_encode(
            ['emailValidated' => false, 'emailValidationDeadline' => $deadline]
        )]);

        self::assertFalse($user(time() + 60)->isBlockedByEmailValidation());
        self::assertTrue($user(time() + 60)->needsEmailValidation());
        self::assertTrue($user(time() - 1)->isBlockedByEmailValidation());
        // A new account has no deadline
        self::assertTrue($user(null)->isBlockedByEmailValidation());
    }

    public function testConfirmingEndsTheDeadline(): void
    {
        $this->mode('required', ['grace' => 864000]);
        $user = $this->user(['metadata' => json_encode([
            'emailValidated' => false,
            'emailValidationDeadline' => mktime(23, 59, 59, 1, 12, 2027),
            'emailValidationSentAt' => 1,
        ])]);
        self::assertSame('12.01.2027', EmailVerification::formatDeadline($user));

        EmailVerification::markValidated($user);
        self::assertSame('', EmailVerification::formatDeadline($user));
        self::assertTrue($user->hasValidatedEmail());
        self::assertNull($user->metadata->getEmailValidationSentAt());
    }

    /**
     * Such as before the migrations. The next sign-in tries again.
     */
    public function testAnErrorDoesNotStopTheSignIn(): void
    {
        $this->mode('required', ['grace' => 864000]);
        $manager = \Mockery::mock();
        $manager->shouldReceive('hasField')->andReturn(false);
        $user = \Mockery::mock(User::class)->makePartial();
        $user->shouldReceive('getManager')->andReturn($manager);
        $log = tempnam(sys_get_temp_dir(), 'log');
        $before = ini_set('error_log', $log);
        try {
            EmailVerification::startGrace($user);
        } finally {
            ini_set('error_log', (string) $before);
            unlink($log);
        }
        self::assertFalse($user->isBlockedByEmailValidation());
    }

    private function user(array $data): User
    {
        return new User($data + ['id' => 7, 'email' => 'jane@example.com']);
    }

    private function mode(string $mode, array $more = []): void
    {
        ConfigHelper::setConfig(new Config(['hello' => ['email_verification' => ['mode' => $mode] + $more]]));
    }
}
