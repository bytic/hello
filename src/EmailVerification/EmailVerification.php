<?php

declare(strict_types=1);

namespace ByTIC\Hello\EmailVerification;

use ByTIC\Hello\Models\Users\UserMetadata;
use ByTIC\Hello\Notifications\UserNotifications;
use ByTIC\Hello\Utility\ConfigHelper;
use ByTIC\Hello\Utility\SiteUrl;
use Nip\Records\EventManager\Events\Event;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAccountStatusException;
use Symfony\Component\Security\Http\Authenticator\Passport\Credentials\PasswordCredentials;
use Symfony\Component\Security\Http\Event\CheckPassportEvent;

/**
 * Checks that an e-mail address belongs to the user, with a link. It is the key "email_verification" of config/hello.php.
 *
 * The state is in the column "metadata" of the user. See UserMetadata.
 */
final class EmailVerification
{
    public const OFF = 'off';

    /** The user can sign in, and the application decides what to do with $user->needsEmailValidation() */
    public const REMINDER = 'reminder';

    /** The user cannot sign in */
    public const REQUIRED = 'required';

    public const EXPIRES = 86400;
    public const RESEND_AFTER = 60;

    /** The last user with the right password who could not sign in */
    private static $refused = null;

    public static function mode(): string
    {
        $mode = ConfigHelper::get('email_verification.mode', self::OFF) ?: self::OFF;
        if (!in_array($mode, [self::OFF, self::REMINDER, self::REQUIRED], true)) {
            throw new \InvalidArgumentException(
                'The key email_verification.mode of config/hello.php must be "off", "reminder" or "required".'
            );
        }

        return $mode;
    }

    public static function isEnabled(): bool
    {
        return self::OFF !== self::mode();
    }

    public static function isRequired(): bool
    {
        return self::REQUIRED === self::mode();
    }

    /**
     * From now on the user has to confirm the address. The caller saves the user and then calls send().
     */
    public static function start($user): void
    {
        self::checkSetup($user);
        $metadata = UserMetadata::of($user)->setEmailValidated(false);
        if (null !== $metadata->getEmailValidationDeadline()) {
            // It was for the old address
            $metadata->setEmailValidationDeadline(null);
        }
        self::newCode($user);
    }

    /**
     * How long the users from before the verification can still sign in, in seconds. 0 if they have nothing to confirm.
     */
    public static function grace(): int
    {
        return self::isRequired() ? max(0, (int) ConfigHelper::get('email_verification.grace')) : 0;
    }

    /**
     * If this sign-in is the first one of a user from before the verification.
     */
    public static function startsGraceFor($user): bool
    {
        return self::grace() > 0 && UserMetadata::of($user)->isEmailUnknown();
    }

    /**
     * Saves until when the user can sign in without confirming, and sends the link. It never stops the sign-in: if
     * something is missing, the reason is in the log and the next sign-in tries again.
     */
    public static function startGrace($user): void
    {
        try {
            self::checkSetup($user);
            // As it is in the database, because a user who signs in has only a copy of the values
            $stored = $user->getManager()->findOne($user->id);
            if (!$stored || !self::startsGraceFor($stored)) {
                return;
            }
            UserMetadata::of($stored)
                ->setEmailValidated(false)
                // Until the end of the day, which is what the user reads
                ->setEmailValidationDeadline(strtotime('tomorrow', time() + self::grace()) - 1);
            self::newCode($stored);
            if (!self::saveIfUnchanged($stored)) {
                return;
            }
        } catch (\Throwable $error) {
            UserNotifications::log(UserNotifications::VERIFY_EXISTING_EMAIL, $error);

            return;
        }
        self::send($stored);
        $metadata = $stored->getOriginalData()[MetadataColumn::COLUMN];
        $user->metadata = $metadata;
        // Saved already
        $user->fillOriginal([MetadataColumn::COLUMN => $metadata]);
    }

    public static function isInGrace($user): bool
    {
        return self::isRequired() && (int) UserMetadata::of($user)->getEmailValidationDeadline() >= time();
    }

    /**
     * For a message to a user who is signed in. It reads the database, because the session can have the values from before
     * the user confirmed.
     *
     * @return string|null The last day, or null if there is nothing to confirm
     */
    public static function pendingDeadline($user): ?string
    {
        if (!self::isRequired() || !is_object($user) || !method_exists($user, 'needsEmailValidation') || !$user->id) {
            return null;
        }
        $stored = $user->getManager()->findOne($user->id);

        return $stored && $stored->needsEmailValidation() && self::isInGrace($stored)
            ? self::formatDeadline($stored)
            : null;
    }

    public static function formatDeadline($user): string
    {
        $deadline = UserMetadata::of($user)->getEmailValidationDeadline();

        return null === $deadline ? '' : date('d.m.Y', $deadline);
    }

    /**
     * The caller saves the user. For a user who followed a link, see confirm().
     */
    public static function markValidated($user): void
    {
        $metadata = UserMetadata::of($user)->setEmailValidated(true)->setEmailValidationCode(null);
        if (null !== $metadata->getEmailValidationDeadline()) {
            $metadata->setEmailValidationDeadline(null);
        }
        if (null !== $metadata->getEmailValidationSentAt()) {
            $metadata->setEmailValidationSentAt(null);
        }
    }

    /**
     * Saves that the address is right, in one step and only if the address and the link did not change since the user was
     * loaded. So a link works once, and never for an address that was changed meanwhile.
     */
    public static function confirm($user): bool
    {
        self::markValidated($user);

        return self::saveIfUnchanged($user);
    }

    /**
     * Sends the link of start(). The user is saved already, so an error only goes to the log, and the user can ask for
     * another link.
     */
    public static function send($user): void
    {
        UserNotifications::attempt(
            $user,
            self::isInGrace($user) ? UserNotifications::VERIFY_EXISTING_EMAIL : UserNotifications::VERIFY_EMAIL
        );
    }

    /**
     * Sends another link, and the one before stops working. Not if the last one was sent a moment ago.
     */
    public static function resend($user): void
    {
        if (!$user->needsEmailValidation()) {
            return;
        }
        $sentAt = UserMetadata::of($user)->getEmailValidationSentAt() ?? self::expiresAt($user) - self::expires();
        $wait = (int) ConfigHelper::get('email_verification.resend_after', self::RESEND_AFTER);
        if (time() - $sentAt < $wait) {
            return;
        }
        self::checkSetup($user);
        self::newCode($user);
        if (self::saveIfUnchanged($user)) {
            self::send($user);
        }
    }

    /**
     * For a user who was refused with the right password, and whose link does not work anymore.
     */
    public static function resendIfExpired($user): void
    {
        $stored = $user->getManager()->findOne($user->id);
        if ($stored && self::expiresAt($stored) < time()) {
            self::resend($stored);
        }
    }

    /**
     * @param mixed $users The manager of the users
     * @param mixed $token What came in the request
     *
     * @return mixed|null The user, or null if the link is wrong, expired or used
     */
    public static function findUser($users, $token)
    {
        if (!is_string($token) || !preg_match('/^([\w-]{1,64})\.([0-9a-f]{64})$/D', $token, $parts)) {
            return null;
        }
        $user = $users->findOne($parts[1]);
        if (!$user || (string) $user->id !== $parts[1] || $user->hasValidatedEmail() || self::expiresAt($user) < time()) {
            return null;
        }
        $hash = explode('.', (string) UserMetadata::of($user)->getEmailValidationCode(), 2)[1] ?? '';

        return hash_equals($hash, self::hash($user, $parts[2])) ? $user : null;
    }

    public static function url($user, string $code): string
    {
        $route = ConfigHelper::get('email_verification.route', 'frontend.verify_email');

        return SiteUrl::to($route, ['token' => $user->id . '.' . $code]);
    }

    public static function expires(): int
    {
        return (int) ConfigHelper::get('email_verification.expires', self::EXPIRES);
    }

    /**
     * A new address has to be confirmed again, whoever changes it.
     *
     * @param mixed $users The manager of the users
     */
    public static function watch($users): void
    {
        $changed = new \WeakMap();
        $users::updating(static function (Event $event) use ($changed): void {
            $user = $event->getRecord();
            $original = $user->getOriginalData();
            if (
                // Not loaded from the database, so there is nothing to compare. An empty address is there, as null or ''.
                !array_key_exists('email', $original)
                || '' === trim((string) $user->email)
                || self::isSameEmail($original['email'], $user->email)
                || !method_exists($user, 'hasValidatedEmail')
            ) {
                return;
            }
            self::start($user);
            $changed[$user] = true;
        });
        $users::updated(static function (Event $event) use ($changed): void {
            $user = $event->getRecord();
            if (isset($changed[$user])) {
                unset($changed[$user]);
                self::send($user);
            }
        });
    }

    /**
     * Refuses the right password too, in any sign-in that goes through bytic/auth. It runs after the password check, so
     * that only the user learns why.
     */
    public static function checkPassport(CheckPassportEvent $event): void
    {
        $passport = $event->getPassport();
        if (!$passport->hasBadge(PasswordCredentials::class)) {
            return;
        }
        $user = $passport->getUser();
        if (method_exists($user, 'isBlockedByEmailValidation') && $user->isBlockedByEmailValidation()) {
            self::$refused = $user;

            throw new CustomUserMessageAccountStatusException('The e-mail address is not confirmed.');
        }
    }

    /**
     * @internal
     */
    public static function takeRefusedUser()
    {
        $user = self::$refused;
        self::$refused = null;

        return $user;
    }

    public static function isSameEmail($one, $other): bool
    {
        return '' !== (string) $one && strtolower(trim((string) $one)) === strtolower(trim((string) $other));
    }

    /**
     * Saves only the metadata, in one step, and only if it and the address are still those that were loaded.
     */
    private static function saveIfUnchanged($user): bool
    {
        $column = MetadataColumn::COLUMN;
        $loaded = $user->getOriginalData()[$column] ?? null;
        $new = $user->getDirty([$column])[$column] ?? null;
        if (null === $new) {
            return false;
        }

        $manager = $user->getManager();
        $query = $manager->newUpdateQuery();
        $query->data([$column => $new]);
        $query->where('`id` = ?', $user->id);
        $query->where("COALESCE(`email`, '') = ?", (string) $user->email);
        // As text, because MySQL does not compare JSON with a string
        $query->where("COALESCE(CAST(`$column` AS CHAR), '') = ?", (string) $loaded);
        $query->execute();
        $saved = 1 === (int) $manager->getDB()->getAdapter()->affectedRows();

        if ($saved) {
            $user->fillOriginal([$column => $new]);
        } else {
            // So that a later update() does not save it
            $user->metadata = $loaded;
        }

        return $saved;
    }

    private static function newCode($user): void
    {
        $code = bin2hex(random_bytes(32));
        $metadata = UserMetadata::of($user);
        // The link of a user from before works until the deadline
        $expiresAt = max(time() + self::expires(), (int) $metadata->getEmailValidationDeadline());
        $metadata->setEmailValidationCode($expiresAt . '.' . self::hash($user, $code))->setEmailValidationSentAt(time());
        $user->setEmailValidationLinkCode($code);
    }

    /**
     * With the address, so that a link for an old one does not confirm the new one.
     */
    private static function hash($user, string $code): string
    {
        return hash('sha256', $code . '|' . strtolower(trim((string) $user->email)));
    }

    private static function expiresAt($user): int
    {
        return (int) explode('.', (string) UserMetadata::of($user)->getEmailValidationCode())[0];
    }

    /**
     * Before the user is saved: without one of these, nobody could confirm.
     */
    private static function checkSetup($user): void
    {
        if (!$user->getManager()->hasField(MetadataColumn::COLUMN)) {
            throw new \LogicException(
                'The users have no column "metadata". Run the migrations of hello to verify e-mail addresses.'
            );
        }
        if (!UserNotifications::available()) {
            throw new \LogicException('Install bytic/notifier-builder 2.2 to verify e-mail addresses.');
        }
        SiteUrl::host();
    }
}
