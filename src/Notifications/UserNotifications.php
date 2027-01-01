<?php

declare(strict_types=1);

namespace ByTIC\Hello\Notifications;

use ByTIC\Hello\Notifications\Users\AccountCreatedNotification;
use ByTIC\Hello\Notifications\Users\PasswordChangedNotification;
use ByTIC\Hello\Notifications\Users\RecoverPasswordNotification;
use ByTIC\Hello\Notifications\Users\ResetPasswordNotification;
use ByTIC\Hello\Utility\ConfigHelper;
use ByTIC\Hello\Utility\PathHelper;
use ByTIC\NotifierBuilder\NotifierBuilder;
use ByTIC\NotifierBuilder\Topics\Actions\SyncTopics;
use ByTIC\NotifierBuilder\Utility\PackageConfig;
use Nip\Container\Container;
use Psr\Log\LoggerInterface;

/**
 * The e-mails to users, sent by bytic/notifier-builder if the application has it.
 */
final class UserNotifications
{
    /** A new password */
    public const RECOVER_PASSWORD = 'recoverPassword';

    /** A link to choose a new password */
    public const RESET_PASSWORD = 'resetPassword';

    /** Off until an admin turns it on */
    public const PASSWORD_CHANGED = 'accountPasswordChanged';

    /** Off until an admin turns it on */
    public const ACCOUNT_CREATED = 'accountCreated';

    /** The class that sends each topic */
    private const CLASSES = [
        self::RECOVER_PASSWORD => RecoverPasswordNotification::class,
        self::RESET_PASSWORD => ResetPasswordNotification::class,
        self::PASSWORD_CHANGED => PasswordChangedNotification::class,
        self::ACCOUNT_CREATED => AccountCreatedNotification::class,
    ];

    private const OPTIONAL = [self::PASSWORD_CHANGED, self::ACCOUNT_CREATED];

    public static function available(): bool
    {
        return class_exists(NotifierBuilder::class) && method_exists(NotifierBuilder::class, 'deliver');
    }

    public static function register(): void
    {
        if (self::available()) {
            NotifierBuilder::addTopics('hello', [self::class, 'topics']);
        }
    }

    /**
     * Puts the e-mails in the database, where an admin edits them. What is there already stays.
     *
     * @return string[] What was created
     */
    public static function createInDatabase(): array
    {
        if (!self::available()) {
            return [];
        }
        self::register();
        // With the changes of the application
        $users = array_intersect_key(PackageConfig::topics()['users'] ?? [], self::topics()['users']);

        return SyncTopics::from(['users' => $users])->handle();
    }

    /**
     * The first texts. The application changes them in config/notifier-builder.php, and an admin in the administration.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function topics(): array
    {
        $topics = [];
        foreach (self::texts() as $trigger => $text) {
            $topics[$trigger] = ['user' => $text + [
                'notification' => self::CLASSES[$trigger],
                'active' => !in_array($trigger, self::OPTIONAL, true),
            ]];
        }

        return ['users' => $topics];
    }

    /**
     * Sends an e-mail that the user waits for.
     *
     * @throws \Throwable If it was not sent
     */
    public static function deliver($user, string $trigger): int
    {
        $sent = NotifierBuilder::deliver($user, $trigger);
        if (0 === $sent) {
            throw new \RuntimeException(sprintf(
                'The notification "%s %s" has no active recipient, so no e-mail was sent. '
                . 'Check its topic in config/notifier-builder.php and in the administration.',
                $user->getManager()->getMorphName(),
                $trigger
            ));
        }

        return $sent;
    }

    /**
     * Sends an optional e-mail. What the user did is saved already, so an error only goes to the log.
     */
    public static function notify($user, string $trigger): void
    {
        if (!self::available()) {
            return;
        }
        try {
            NotifierBuilder::deliver($user, $trigger);
        } catch (\Throwable $error) {
            self::log($trigger, $error);
        }
    }

    /**
     * @return array<string, array{subject: string, content: string}>
     */
    private static function texts(): array
    {
        $texts = require PathHelper::basePath('/resources/notifications/en.php');
        $file = PathHelper::basePath('/resources/notifications/' . basename(self::locale()) . '.php');

        return is_file($file) ? array_replace($texts, require $file) : $texts;
    }

    /**
     * The language of the application and not that of the visitor, because the texts are stored once for everybody.
     */
    private static function locale(): string
    {
        $locale = ConfigHelper::get('notifications.locale');
        if (!$locale && Container::getInstance()?->has('config')) {
            $locale = config('app.locale.default');
        }

        return is_string($locale) && '' !== $locale ? strtolower(substr($locale, 0, 2)) : 'en';
    }

    private static function log(string $trigger, \Throwable $error): void
    {
        $message = 'The notification "' . $trigger . '" was not sent: ' . $error->getMessage();
        $container = Container::getInstance();
        $logger = $container?->has('log') ? $container->get('log') : null;
        if ($logger instanceof LoggerInterface) {
            $logger->error($message, ['exception' => $error]);

            return;
        }
        error_log($message);
    }
}
