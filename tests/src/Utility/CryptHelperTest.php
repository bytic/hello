<?php

namespace ByTIC\Hello\Tests\Utility {

    use ByTIC\Hello\Tests\AbstractTest;
    use ByTIC\Hello\Utility\CryptHelper;

    /**
     * Class CryptHelperTest
     * @package ByTIC\Hello\Tests\Utility
     */
    class CryptHelperTest extends AbstractTest
    {
        public static function testKeyPathFromStoragePath()
        {
            $path = CryptHelper::keyPath('oath.key');
            self::assertSame(
                \Nip\storage_path('hello/keys/oath.key'),
                $path
            );
        }

        public static function testGenerateKeys()
        {
            self::assertTrue(CryptHelper::generateKeys());
            $private = CryptHelper::makeCryptKey('private');
            $public = CryptHelper::makeCryptKey('public');
            self::assertSame(
                openssl_pkey_get_details(openssl_pkey_get_private($private->getKeyContents()))['key'],
                openssl_pkey_get_details(openssl_pkey_get_public($public->getKeyContents()))['key']
            );

            $files = ['oauth-private.key', 'oauth-public.key'];
            foreach ($files as $file) {
                $path = \Nip\storage_path('hello/keys/' . $file);
                self::assertFileExists($path);

                $content = file_get_contents($path);
                self::assertStringStartsWith('-----BEGIN', $content);
                self::assertStringEndsWith('KEY-----', trim($content));

                self::assertGreaterThan(100, filesize($path), "output file [{$file}] should be at least 100bytes");
                unlink($path);
            }
        }
    }
}

namespace Nip {

    /**
     * @param $file
     * @return string
     */
    function storage_path($file)
    {
        return TEST_FIXTURE_PATH . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . $file;
    }
}
