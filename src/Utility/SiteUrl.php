<?php

declare(strict_types=1);

namespace ByTIC\Hello\Utility;

/**
 * The addresses in e-mails.
 *
 * They start with app.url and never with the host of the request: who asks for the e-mail of somebody else can send a
 * host of their own, and would get the token.
 *
 * @internal
 */
final class SiteUrl
{
    public static function to(string $route, array $params): string
    {
        $host = self::host();
        $path = app('router')->assemble($route, $params);

        return $host . '/' . ltrim((string) preg_replace('#^https?://[^/]+#i', '', $path), '/');
    }

    public static function host(): string
    {
        $url = app()->has('config') ? (string) config('app.url') : '';
        if (!preg_match('#^(https?://[^/?\#]+)#i', $url, $host)) {
            throw new \LogicException('Set app.url in config/app.php, such as "https://example.com", to send links.');
        }

        return $host[1];
    }
}
