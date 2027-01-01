<?php

declare(strict_types=1);

namespace ByTIC\Hello\Tests\Notifications;

use ByTIC\Hello\Notifications\UserNotifications;
use ByTIC\Hello\Tests\AbstractTest;
use ByTIC\Hello\Tests\Fixtures\Models\Users\User;
use ByTIC\Hello\Utility\ConfigHelper;
use Nip\Config\Config;

class UserNotificationsTest extends AbstractTest
{
    public function testAnApplicationWithoutConfigurationHasOnlyTheNewPassword(): void
    {
        self::assertSame(['recoverPassword'], array_keys(UserNotifications::topics()['users']));
    }

    public function testConfiguration(): void
    {
        $this->configure(['password_recovery' => ['method' => 'link'], 'notifications' => [
            'registered' => true, 'passwordChanged' => true, 'locale' => 'ro_RO',
        ]]);
        $topics = UserNotifications::topics()['users'];

        self::assertSame(['resetPassword', 'passwordChanged', 'registered'], array_keys($topics));
        self::assertSame('Alege o parolă nouă', $topics['resetPassword']['user']['subject']);
    }

    public function testUnknownLanguageIsEnglish(): void
    {
        $this->configure(['notifications' => ['locale' => 'fr']]);
        self::assertSame('Your new password', UserNotifications::topics()['users']['recoverPassword']['user']['subject']);
    }

    public function testEachLanguageHasTheSameTextsAndFields(): void
    {
        $fields = static function (string $locale): array {
            $texts = require dirname(__DIR__, 3) . '/resources/notifications/' . $locale . '.php';

            return array_map(static function (array $text): array {
                preg_match_all('/\{\{([\w.]+)\}\}/', implode(' ', $text), $found);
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
        $this->configure(['notifications' => ['registered' => true]]);
        $log = tempnam(sys_get_temp_dir(), 'log');
        $before = ini_set('error_log', $log);
        try {
            // There is no database here, so the topic cannot be read
            UserNotifications::notify(new User(), UserNotifications::REGISTERED);
        } finally {
            ini_set('error_log', (string) $before);
        }
        self::assertStringContainsString('"registered" was not sent', (string) file_get_contents($log));
        unlink($log);
    }

    private function configure(array $config): void
    {
        ConfigHelper::setConfig(new Config(['hello' => $config]));
    }
}
