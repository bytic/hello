<?php

declare(strict_types=1);

namespace ByTIC\Hello\Tests\Notifications;

use ByTIC\Hello\Notifications\GenericDelivery;
use ByTIC\Hello\Notifications\NotificationTexts;
use ByTIC\Hello\Notifications\UserNotifications;
use ByTIC\Hello\Tests\AbstractTest;
use ByTIC\Hello\Tests\Fixtures\Models\Users\User;
use ByTIC\Hello\Utility\ConfigHelper;
use ByTIC\NotifierBuilder\Notifications\NotificationFactory;
use ByTIC\NotifierBuilder\Topics\PackageTopics;
use Nip\Config\Config;
use Nip\Container\Container;
use Nip\Database\Adapters\MySQLi;
use Nip\I18n\Loader\ArrayLoader;
use Nip\I18n\Translator;
use PHPUnit\Framework\Attributes\DataProvider;

class UserNotificationsTest extends AbstractTest
{
    public function testOnlyTheEmailsThatUsersAskForAreOnAtFirst(): void
    {
        $active = array_map(
            static fn (array $recipients) => $recipients['user']['active'],
            UserNotifications::topics()['users']
        );

        self::assertSame([
            'recoverPassword' => true,
            'resetPassword' => true,
            'accountPasswordChanged' => false,
            'accountCreated' => false,
            'verifyEmail' => true,
            'verifyExistingEmail' => true,
        ], $active);
    }

    public function testEachTopicHasItsClass(): void
    {
        UserNotifications::register();
        foreach (UserNotifications::topics()['users'] as $trigger => $recipients) {
            self::assertSame(
                $recipients['user']['notification'],
                NotificationFactory::classFor('users', $trigger, 'user')
            );
        }
        PackageTopics::forget();
    }

    public function testLanguageOfTheConfiguration(): void
    {
        $this->configure(['notifications' => ['locale' => 'ro_RO']]);
        self::assertSame(
            'Alege o parolă nouă',
            UserNotifications::topics()['users']['resetPassword']['user']['subject']
        );
    }

    public function testUnknownLanguageIsEnglish(): void
    {
        $this->configure(['notifications' => ['locale' => 'fr']]);
        self::assertSame('Your new password', UserNotifications::topics()['users']['recoverPassword']['user']['subject']);
    }

    public function testEachLanguageHasTheSameTextsAndFields(): void
    {
        $fields = static function (string $locale): array {
            $texts = require dirname(__DIR__, 3) . '/resources/lang/' . $locale . '/hello-notifications.php';

            return array_map(static function (string $text): array {
                preg_match_all('/\{\{([\w.]+)\}\}/', $text, $found);
                sort($found[1]);

                return $found[1];
            }, $texts);
        };
        self::assertSame($fields('en'), $fields('ro'));

        $known = array_keys(User::notificationMergeFields());
        self::assertSame([], array_diff(array_merge(...array_values($fields('en'))), $known));
    }

    /**
     * register() keeps the password that the user chose in "new_password".
     */
    public function testThePasswordOfARegistrationIsNotAField(): void
    {
        $user = new User();
        $user->new_password = 'chosen';

        self::assertNull(User::notificationMergeFields()['user.password']($user));
    }

    public function testAnOptionalEmailThatFailsDoesNotStopTheUser(): void
    {
        $log = tempnam(sys_get_temp_dir(), 'log');
        $before = ini_set('error_log', $log);
        try {
            // There is no database here, so the topic cannot be read
            UserNotifications::notify(new User(), UserNotifications::ACCOUNT_CREATED);
        } finally {
            ini_set('error_log', (string) $before);
        }
        self::assertStringContainsString('"accountCreated" was not sent', (string) file_get_contents($log));
        unlink($log);
    }

    public function testTheApplicationCanTranslateAGenericText(): void
    {
        $translator = new Translator('ro');
        $translator->addLoader('array', new ArrayLoader());
        $translator->addResource('array', ['hello-notifications.accountCreated.subject' => 'Salut'], 'ro');
        Container::getInstance()->set('translator', $translator);
        try {
            self::assertSame('Salut', NotificationTexts::get('accountCreated')['subject']);
            self::assertSame('Alege o parolă nouă', NotificationTexts::get('resetPassword')['subject']);
            self::assertSame('Choose a new password', NotificationTexts::get('resetPassword', 'en')['subject']);
        } finally {
            Container::getInstance()->remove('translator');
        }
    }

    #[DataProvider('tables')]
    public function testTheTranslationsAreForAnApplicationWithoutTheTables(array $tables, bool $generic): void
    {
        $adapter = \Mockery::mock(MySQLi::class)->makePartial();
        $adapter->shouldReceive('getTables')->andReturn(array_fill_keys($tables, ['type' => 'table']));
        $connection = app('db')->connection('main');
        $before = $connection->getAdapter();
        $connection->setAdapter($adapter);
        try {
            self::assertSame($generic, GenericDelivery::isNeeded());
        } finally {
            $connection->setAdapter($before);
        }
    }

    public static function tables(): array
    {
        return [
            'none' => [['users'], true],
            'some' => [['notifications-topics', 'users'], true],
            'all' => [['notifications-topics', 'notifications-recipients', 'notifications-templates'], false],
        ];
    }

    private function configure(array $config): void
    {
        ConfigHelper::setConfig(new Config(['hello' => $config]));
    }
}
