<?php

declare(strict_types=1);

namespace ByTIC\Hello\Connect;

/**
 * Where the login pages are shown when another application of the same root domain opens them.
 */
final class Display
{
    public const PARAM = 'display';

    /** In the iframe of the dialog that sdk.js opens */
    public const MODAL = 'modal';

    /** In a window of their own, because Google and Facebook refuse to be shown in an iframe */
    public const POPUP = 'popup';

    public static function from(mixed $value): ?string
    {
        return in_array($value, [self::MODAL, self::POPUP], true) ? $value : null;
    }

    /**
     * The applications share the session only on the same root domain, so only they can show the pages in an iframe.
     * Browsers ignore X-Frame-Options when this policy is present.
     */
    public static function framePolicy(string $host, ?string $rootDomain): string
    {
        if (!$rootDomain || !str_contains($rootDomain, '.') || !preg_match('/^[a-z0-9.-]+$/i', $rootDomain)) {
            return "frame-ancestors 'self'";
        }
        $port = preg_match('/:(\d+)$/', $host, $match) ? ':' . $match[1] : '';

        return sprintf("frame-ancestors 'self' %s *.%s", $rootDomain . $port, $rootDomain . $port);
    }
}
