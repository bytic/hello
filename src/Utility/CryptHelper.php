<?php

namespace ByTIC\Hello\Utility;

use League\OAuth2\Server\CryptKey;
use phpseclib3\Crypt\RSA as RSA3;
use phpseclib4\Crypt\RSA as RSA4;

/**
 * Class Helper
 * @package ByTIC\Hello\Utility
 */
class CryptHelper
{
    /**
     * The storage location of the encryption keys.
     *
     * @var string
     */
    public static $keyPath;

    /**
     * Set the storage location of the encryption keys.
     *
     * @param string $path
     * @return void
     */
    public static function loadKeysFrom($path)
    {
        static::$keyPath = $path;
    }

    /**
     * The location of the encryption keys.
     *
     * @param string $file
     * @return string
     */
    public static function keyPath($file)
    {
        $file = ltrim($file, '/\\');
        if (static::$keyPath) {
            return rtrim(static::$keyPath, '/\\') . DIRECTORY_SEPARATOR . $file;
        }
        if (function_exists('Nip\storage_path')) {
            return \Nip\storage_path('hello/keys/' . $file);
        }

        if (function_exists('storage_path')) {
            return storage_path('hello/keys/' . $file);
        }
        return PathHelper::keys($file);
    }

    /**
     * @param null $basePath
     * @return bool
     */
    public static function generateKeys($basePath = null)
    {
        $privateKeyName = 'oauth-private.key';
        $publicKeyName = 'oauth-public.key';
        $privateKeyPath = $basePath ? $basePath . DIRECTORY_SEPARATOR . $privateKeyName : static::keyPath($privateKeyName);
        $publicKeyPath = $basePath ? $basePath . DIRECTORY_SEPARATOR . $publicKeyName : static::keyPath($publicKeyName);

        $privateKey = class_exists(RSA4::class) ? RSA4::createKey(2048) : RSA3::createKey(2048);
        $publicKey = $privateKey->getPublicKey();

        return file_put_contents($privateKeyPath, $privateKey->toString('PKCS8')) !== false
            && chmod($privateKeyPath, 0600)
            && file_put_contents($publicKeyPath, $publicKey->toString('PKCS8')) !== false
            && chmod($publicKeyPath, 0600);
    }

    /**
     * @param $type
     * @return CryptKey
     */
    public static function makeCryptKey($type)
    {
//        $configKey = null;
        $configKey = ConfigHelper::get($type . '_key');

        $key = $configKey ? str_replace('\\n', "\n", $configKey) : null;
        if (!$key) {
            $path = CryptHelper::keyPath('oauth-' . $type . '.key');
            if (!file_exists($path)) {
                CryptHelper::generateKeys(dirname($path));
            }
            $key = 'file://' . $path;
        }

        return new CryptKey($key, null, false);
    }
}
