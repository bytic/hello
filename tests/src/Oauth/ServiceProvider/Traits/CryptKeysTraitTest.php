<?php

namespace ByTIC\Hello\Tests\Oauth\ServiceProvider\Traits;

use ByTIC\Hello\HelloServiceProvider;
use ByTIC\Hello\Tests\AbstractTest;
use ByTIC\Hello\Utility\ConfigHelper;
use Mockery as m;
use Nip\Container\Container;

/**
 * Class CryptKeysTraitTest
 * @package ByTIC\Hello\Tests\Oauth\ServiceProvider\Traits
 */
class CryptKeysTraitTest extends AbstractTest
{
    public function testCanUseCryptoKeysFromConfig()
    {
        $key = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_RSA, 'private_key_bits' => 2048]);
        openssl_pkey_export($key, $pem);
        $config = m::mock(\Nip\Config\Config::class);
        $config->shouldReceive('get')->with('hello.private_key', null)
            ->andReturn(str_replace("\n", '\n', $pem));

        $provider = new HelloServiceProvider();
        $provider->setContainer(new Container());

        ConfigHelper::setConfig($config);

        // Call protected makeCryptKey method
        $cryptKey = (function () {
            return $this->makeCryptKey('private');
        })->call($provider);

        self::assertSame($pem, $cryptKey->getKeyContents());
    }
}
