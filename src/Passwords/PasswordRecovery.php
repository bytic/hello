<?php

declare(strict_types=1);

namespace ByTIC\Hello\Passwords;

use ByTIC\Hello\Utility\ConfigHelper;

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

    /**
     * The address starts with app.url and never with the host of the request: who asks for the e-mail of somebody else can
     * send a host of their own, and would get the token.
     */
    public static function url($user): string
    {
        $url = app()->has('config') ? (string) config('app.url') : '';
        if (!preg_match('#^(https?://[^/?\#]+)#i', $url, $host)) {
            throw new \LogicException('Set app.url in config/app.php, such as "https://example.com", to send links.');
        }
        $route = ConfigHelper::get('password_recovery.route', 'frontend.reset_password');
        $path = app('router')->assemble($route, ['token' => ResetToken::create($user)]);

        return $host[1] . '/' . ltrim((string) preg_replace('#^https?://[^/]+#i', '', $path), '/');
    }
}
