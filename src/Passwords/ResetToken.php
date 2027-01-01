<?php

declare(strict_types=1);

namespace ByTIC\Hello\Passwords;

use ByTIC\Hello\Utility\ConfigHelper;

/**
 * The token in the link to choose a new password.
 *
 * Nothing is stored: it is signed with APP_SECRET, and with the e-mail and the password of the user. So it works until
 * it expires or one of them changes, which means only once.
 */
final class ResetToken
{
    public const EXPIRES = 3600;

    public static function create($user): string
    {
        $secret = self::secret();
        if ('' === $secret) {
            throw new \LogicException('Set APP_SECRET in the environment, to sign the links that reset a password.');
        }
        $expires = time() + (int) ConfigHelper::get('password_recovery.expires', self::EXPIRES);

        return $user->id . '.' . $expires . '.' . self::sign($user, $expires, $secret);
    }

    /**
     * @param mixed $users The manager of the users
     * @param mixed $token What came in the request
     *
     * @return mixed|null The user, or null if the link is wrong, expired or used
     */
    public static function findUser($users, $token)
    {
        $secret = self::secret();
        if (
            '' === $secret
            || !is_string($token)
            || !preg_match('/^([\w-]{1,64})\.(\d{1,12})\.([0-9a-f]{64})$/D', $token, $parts)
            || (int) $parts[2] < time()
        ) {
            return null;
        }
        $user = $users->findOne($parts[1]);
        if (!$user || (string) $user->id !== $parts[1]) {
            return null;
        }

        return hash_equals(self::sign($user, (int) $parts[2], $secret), $parts[3]) ? $user : null;
    }

    /**
     * Saves the new password in one step, and only if the old one and the address of the link are still there. So of two
     * requests with the same link at the same time, one fails.
     */
    public static function replacePassword($user, string $old): bool
    {
        $manager = $user->getManager();
        $query = $manager->newUpdateQuery();
        $query->data(['password' => $user->password]);
        $query->where('`id` = ?', $user->id);
        $query->where("COALESCE(`password`, '') = ?", $old);
        $query->where("COALESCE(`email`, '') = ?", (string) $user->email);
        $query->execute();

        return 1 === (int) $manager->getDB()->getAdapter()->affectedRows();
    }

    private static function sign($user, int $expires, string $secret): string
    {
        $payload = json_encode([
            'hello-password-reset',
            $user->getManager()->getTable(),
            (string) $user->id,
            $expires,
            (string) $user->email,
            (string) $user->password,
        ], JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE);

        return hash_hmac('sha256', $payload, $secret);
    }

    private static function secret(): string
    {
        return (string) ($_ENV['APP_SECRET'] ?? getenv('APP_SECRET'));
    }
}
