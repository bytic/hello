<?php

declare(strict_types=1);

namespace ByTIC\Hello\Notifications;

use ByTIC\Hello\Passwords\PasswordRecovery;
use ByTIC\Hello\Utility\ConfigHelper;
use ByTIC\Hello\Utility\PathHelper;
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

    /** Only if the application turns it on */
    public const PASSWORD_CHANGED = 'passwordChanged';

    /** Only if the application turns it on */
    public const REGISTERED = 'registered';

    private const OPTIONAL = [self::PASSWORD_CHANGED, self::REGISTERED];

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
     * The first texts. The application changes them in config/notifier-builder.php or in the administration.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function topics(): array
    {
        $texts = self::texts();
        $triggers = [PasswordRecovery::usesLink() ? self::RESET_PASSWORD : self::RECOVER_PASSWORD];
        foreach (self::OPTIONAL as $trigger) {
            if (self::isOn($trigger)) {
                $triggers[] = $trigger;
            }
        }
        $topics = [];
        foreach ($triggers as $trigger) {
            $topics[$trigger] = ['user' => $texts[$trigger]];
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
        if (!self::isOn($trigger) || !self::available()) {
            return;
        }
        try {
            NotifierBuilder::deliver($user, $trigger);
        } catch (\Throwable $error) {
            self::log($trigger, $error);
        }
    }

    private static function isOn(string $trigger): bool
    {
        return (bool) ConfigHelper::get('notifications.' . $trigger, false);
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
