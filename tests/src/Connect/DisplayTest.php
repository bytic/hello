<?php

declare(strict_types=1);

namespace ByTIC\Hello\Tests\Connect;

use ByTIC\Hello\Connect\Display;
use PHPUnit\Framework\TestCase;

final class DisplayTest extends TestCase
{
    public function testOnlyKnownDisplaysAreAccepted(): void
    {
        self::assertSame('modal', Display::from('modal'));
        self::assertSame('popup', Display::from('popup'));
        foreach ([null, '', 'page', ['modal'], true] as $value) {
            self::assertNull(Display::from($value));
        }
    }

    public function testOnlyTheSameRootDomainCanFrameThePages(): void
    {
        self::assertSame(
            "frame-ancestors 'self' example.com *.example.com",
            Display::framePolicy('hello.example.com', 'example.com')
        );
        self::assertSame(
            "frame-ancestors 'self' example.com:8080 *.example.com:8080",
            Display::framePolicy('hello.example.com:8080', 'example.com')
        );
        foreach ([null, '', 'localhost', 'com', "example.com; script-src *"] as $domain) {
            self::assertSame("frame-ancestors 'self'", Display::framePolicy('hello.example.com', $domain));
        }
    }
}
