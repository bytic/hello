<?php

declare(strict_types=1);

namespace ByTIC\Hello\Passwords;

use ByTIC\Hello\Utility\ConfigHelper;
use ByTIC\Hello\Utility\SiteUrl;

/**
 * What a user who forgot the password gets: a new password, or a link to choose one.
 */
final class PasswordRecovery
{
    public const PASSWORD = 'password';
    public const LINK = 'link';

    public static function usesLink(): bool
    {
        $method = ConfigHelper::get('password_recovery.method', self::PASSWORD) ?: self::PASSWORD;
        if (!in_array($method, [self::PASSWORD, self::LINK], true)) {
            throw new \InvalidArgumentException(
                'The key password_recovery.method of config/hello.php must be "password" or "link".'
            );
        }

        return self::LINK === $method;
    }

    public static function url($user): string
    {
        $route = ConfigHelper::get('password_recovery.route', 'frontend.reset_password');

        return SiteUrl::to($route, ['token' => ResetToken::create($user)]);
    }
}
