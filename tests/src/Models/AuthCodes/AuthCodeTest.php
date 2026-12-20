<?php

namespace ByTIC\Hello\Tests\Models\AuthCodes;

use ByTIC\Hello\Models\AuthCodes\AuthCode;
use ByTIC\Hello\Tests\AbstractTest;

class AuthCodeTest extends AbstractTest
{
    public function testRedirectUriPreservesTheExactCallback(): void
    {
        $code = new AuthCode();
        self::assertNull($code->getRedirectUri());

        $uri = 'https://example.com/callback?items=a,b';
        $code->setRedirectUri($uri);
        self::assertSame($uri, $code->getRedirectUri());
        self::assertSame($uri, $code->getAttribute('redirect_uri'));
    }
}
