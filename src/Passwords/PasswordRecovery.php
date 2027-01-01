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
     * The address starts with app.url if the application has it. The host of the request is a second choice, because
     * who asks for the e-mail can send another host.
     */
    public static function url($user): string
    {
        $route = ConfigHelper::get('password_recovery.route', 'frontend.reset_password');
        $parameters = ['token' => ResetToken::create($user)];
        $url = app()->has('config') ? (string) config('app.url') : '';
        if (!preg_match('#^(https?://[^/]+)#i', $url, $host)) {
            return app('router')->assembleFull($route, $parameters);
        }
        $path = app('router')->assemble($route, $parameters);

        return preg_match('#^https?://#i', $path)
            ? (string) preg_replace('#^https?://[^/]+#i', $host[1], $path)
            : $host[1] . '/' . ltrim($path, '/');
    }
}
