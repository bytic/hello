<?php

declare(strict_types=1);

namespace ByTIC\Hello\Notifications;

use ByTIC\Hello\Notifications\Users\AccountCreatedNotification;
use ByTIC\Hello\Notifications\Users\PasswordChangedNotification;
use ByTIC\Hello\Notifications\Users\RecoverPasswordNotification;
use ByTIC\Hello\Notifications\Users\ResetPasswordNotification;
use ByTIC\Hello\Notifications\Users\VerifyEmailNotification;
use ByTIC\Hello\Notifications\Users\VerifyExistingEmailNotification;
use ByTIC\Hello\Utility\ConfigHelper;
use ByTIC\NotifierBuilder\NotifierBuilder;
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

    /** A link to confirm the e-mail address */
    public const VERIFY_EMAIL = 'verifyEmail';

    /** The same, for a user from before the verification, who has until a date */
    public const VERIFY_EXISTING_EMAIL = 'verifyExistingEmail';

    /** The class that sends each topic */
    private const CLASSES = [
        self::RECOVER_PASSWORD => RecoverPasswordNotification::class,
        self::RESET_PASSWORD => ResetPasswordNotification::class,
        self::PASSWORD_CHANGED => PasswordChangedNotification::class,
        self::ACCOUNT_CREATED => AccountCreatedNotification::class,
        self::VERIFY_EMAIL => VerifyEmailNotification::class,
        self::VERIFY_EXISTING_EMAIL => VerifyExistingEmailNotification::class,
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
     * The topics with their first texts, which come from the translations. The application changes them in
     * config/notifier-builder.php. notifier-builder puts them in its tables, where an admin edits them.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function topics(): array
    {
        $topics = [];
        foreach (self::CLASSES as $trigger => $class) {
            $topics[$trigger] = ['user' => NotificationTexts::get($trigger, self::locale()) + [
                'notification' => $class,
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
        $sent = self::send($user, $trigger);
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
     * Sends an e-mail that the user can ask for again. If it was not sent, the reason is in the log.
     */
    public static function attempt($user, string $trigger): void
    {
        try {
            self::deliver($user, $trigger);
        } catch (\Throwable $error) {
            self::log($trigger, $error);
        }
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
            self::send($user, $trigger);
        } catch (\Throwable $error) {
            self::log($trigger, $error);
        }
    }

    /**
     * The text of the database, or the translation if the application does not have the tables of notifier-builder.
     */
    private static function send($user, string $trigger): int
    {
        return GenericDelivery::isNeeded()
            ? GenericDelivery::send($user, $trigger)
            : NotifierBuilder::deliver($user, $trigger);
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

        return is_string($locale) && '' !== $locale ? $locale : 'en';
    }

    /**
     * @internal
     */
    public static function log(string $trigger, \Throwable $error): void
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
