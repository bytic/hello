<?php

declare(strict_types=1);

namespace ByTIC\Hello\Tests\Oauth\External;

use ByTIC\Hello\Oauth\External\Authorizations;
use ByTIC\Hello\Oauth\External\ClientMetadata;
use ByTIC\Hello\Oauth\External\Server;
use ByTIC\Hello\Tests\AbstractTest;
use ByTIC\Hello\Utility\ModelsHelper;
use Defuse\Crypto\Key;
use Laminas\Diactoros\ServerRequest;
use Lcobucci\JWT\Encoding\JoseEncoder;
use Lcobucci\JWT\Token\Parser;
use League\OAuth2\Server\CryptKey;
use League\OAuth2\Server\Entities\UserEntityInterface;
use League\OAuth2\Server\Exception\OAuthServerException;
use Nip\Cache\Stores\Repository;
use Nip\Container\Container;
use Nip\Database\Connections\Connection;
use Nip\Records\Locator\ModelLocator;
use Symfony\Component\Cache\Adapter\ArrayAdapter;

final class ServerTest extends AbstractTest
{
    private const CLIENT = 'https://client.test/oauth/client.json';
    private const CALLBACK = 'https://client.test/callback';
    private const RESOURCE = 'https://resource.test/mcp.php';
    private const ISSUER = 'https://issuer.test';

    public function testMetadataOnlyAdvertisesImplementedGrants(): void
    {
        $meta = Server::metadata(self::ISSUER, 'read');
        self::assertSame(['authorization_code', 'refresh_token'], $meta['grant_types_supported']);
        self::assertSame(['code'], $meta['response_types_supported']);
        self::assertSame(['S256'], $meta['code_challenge_methods_supported']);
        self::assertSame(['none'], $meta['token_endpoint_auth_methods_supported']);
        self::assertTrue($meta['authorization_response_iss_parameter_supported']);
        self::assertTrue($meta['client_id_metadata_document_supported']);
        self::assertArrayNotHasKey('registration_endpoint', $meta);
    }

    public function testRejectsUntrustedOrIncompatibleMetadataBeforePersistence(): void
    {
        $valid = [
            'client_id' => self::CLIENT, 'client_name' => 'App',
            'redirect_uris' => [self::CALLBACK], 'token_endpoint_auth_method' => 'none',
        ];
        foreach ([
            ['client_id' => 'https://other.test/client.json'],
            ['redirect_uris' => [self::CALLBACK . '/different']],
            ['token_endpoint_auth_method' => 'private_key_jwt'],
            ['grant_types' => ['password']],
            ['response_types' => ['token']],
        ] as $invalid) {
            $clients = new ClientMetadata(new \mysqli(), [self::CLIENT => [self::CALLBACK]],
                static function ($url) use ($invalid, $valid) {
                    self::assertSame(self::CLIENT, $url);
                    return $invalid + $valid;
                }, new Repository(new ArrayAdapter()));
            self::assertNull($clients->getClientEntity('https://unlisted.test/client.json'));
            self::assertNull($clients->getClientEntity(self::CLIENT));
        }
    }

    public function testAuthorizationLifecycle(): void
    {
        $database = getenv('HELLO_MYSQL_TEST_DATABASE');
        if (!$database) {
            self::markTestSkipped('Set HELLO_MYSQL_TEST_DATABASE to a migrated disposable database.');
        }
        self::assertMatchesRegularExpression('/^oauth_test_[a-z0-9_]+$/D', $database);
        $container = Container::getInstance();
        $old = $container->get('db.connection');
        $connection = new Connection(false);
        $connection->connect('localhost', getenv('HELLO_MYSQL_USER') ?: 'root', getenv('HELLO_MYSQL_PASSWORD') ?: '', $database);
        $container->set('db.connection', $connection);
        try {
            // Other unit tests initialize the ORM with mock table descriptions.
            ModelsHelper::reset();
            foreach (array_filter(ModelsHelper::repositories()) as $class) {
                ModelLocator::set($class, (new $class())->setDB($connection));
            }
            $this->exerciseServer($connection->getPdo());
        } finally {
            $container->set('db.connection', $old);
        }
    }

    private function exerciseServer(\mysqli $db): void
    {
        $db->query("INSERT IGNORE INTO oauth_scopes (identifier, created) VALUES ('read', UTC_TIMESTAMP())");
        $clients = new ClientMetadata($db, [self::CLIENT => [self::CALLBACK]], static function ($url) {
            self::assertSame(self::CLIENT, $url);
            return [
                'client_id' => $url, 'client_name' => 'Test', 'redirect_uris' => [self::CALLBACK, 'https://other.test/'],
                'token_endpoint_auth_method' => 'private_key_jwt', 'token_endpoint_auth_methods_supported' => ['none'],
                'grant_types' => ['authorization_code', 'refresh_token'],
            ];
        }, new Repository(new ArrayAdapter()));
        self::assertNull($clients->getClientEntity('https://unlisted.test/client.json'));
        $key = openssl_pkey_new(['private_key_bits' => 2048]);
        openssl_pkey_export($key, $pem);
        $allowed = true;
        $links = new Authorizations($db);
        $server = new Server($clients, $links, new CryptKey($pem), Key::createNewRandomKey(), self::ISSUER, self::RESOURCE, 'read',
            static function ($subject, $context) use (&$allowed) {
                return $allowed && $subject === 'users|123' ? $context : null;
            });
        $user = $this->createStub(UserEntityInterface::class);
        $user->method('getIdentifier')->willReturn('users|123');
        $verifier = bin2hex(random_bytes(32));
        $base = ['client_id' => self::CLIENT, 'resource' => self::RESOURCE];
        $params = $base + [
            'redirect_uri' => self::CALLBACK, 'state' => 'expected', 'response_type' => 'code', 'scope' => 'read',
            'code_challenge_method' => 'S256',
            'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '='),
        ];
        $request = new ServerRequest();
        foreach (['resource' => 'https://wrong.test', 'code_challenge_method' => 'plain', 'scope' => 'other',
                     'response_type' => 'token', 'client_id' => 'https://unlisted.test', 'code_challenge' => '',
                     'redirect_uri' => 'https://other.test/'] as $name => $bad) {
            $this->denied(fn () => $server->validate($request->withQueryParams([$name => $bad] + $params)));
        }
        $auth = $server->validate($request->withQueryParams($params));
        $error = $this->denied(fn () => $server->complete($auth, $user, null));
        self::assertStringContainsString('iss=' . rawurlencode(self::ISSUER), $server->error($error)->getHeaderLine('Location'));
        $response = $server->complete($auth, $user, ['organization' => 12]);
        parse_str(parse_url($response->getHeaderLine('Location'), PHP_URL_QUERY), $result);
        self::assertSame(self::ISSUER, $result['iss']);
        self::assertSame('expected', $result['state']);
        $exchange = $base + ['grant_type' => 'authorization_code', 'code' => $result['code'],
            'redirect_uri' => self::CALLBACK, 'code_verifier' => $verifier];
        $send = fn ($params) => $server->exchange($request->withParsedBody($params));
        $this->denied(fn () => $send(['code_verifier' => str_repeat('a', 64)] + $exchange));
        $this->denied(fn () => $send(['resource' => 'https://wrong.test'] + $exchange));
        $this->denied(fn () => $send(['redirect_uri' => 'https://other.test/'] + $exchange));
        $this->denied(fn () => $send(['client_secret' => 'ignored'] + $exchange));
        $this->denied(fn () => $send(['grant_type' => 'personal_access'] + $exchange));
        $this->denied(fn () => $server->exchange($request->withParsedBody($exchange)->withHeader('Authorization', 'Basic Zm9vOg==')));
        $tokens = json_decode((string) $send($exchange)->getBody(), true, 16, JSON_THROW_ON_ERROR);
        $this->denied(fn () => $send($exchange));
        $claims = (new Parser(new JoseEncoder()))->parse($tokens['access_token'])->claims();
        self::assertSame(self::ISSUER, $claims->get('iss'));
        self::assertSame([self::RESOURCE], $claims->get('aud'));
        self::assertSame(12, $claims->get('organization'));
        self::assertSame(self::CLIENT, $claims->get('client_id'));
        self::assertSame('users|123', $claims->get('sub'));
        $links->revoke('users|456', $claims->get('authorization_id'));
        self::assertContains($claims->get('authorization_id'), array_column($links->forUser('users|123'), 'identifier'));
        self::assertSame('read', $claims->get('scope'));
        self::assertEqualsWithDelta(300, $tokens['expires_in'], 2);
        $refresh = $base + ['grant_type' => 'refresh_token', 'refresh_token' => $tokens['refresh_token']];
        $this->denied(fn () => $send(['scope' => 'other'] + $refresh));
        $this->denied(fn () => $send(['resource' => 'https://other.test/'] + $refresh));
        $allowed = false;
        $this->denied(fn () => $send($refresh));
        $allowed = true;
        $new = json_decode((string) $send($refresh)->getBody(), true, 16, JSON_THROW_ON_ERROR);
        self::assertNotSame($tokens['refresh_token'], $new['refresh_token']);
        self::assertTrue(ModelsHelper::accessTokens()->isAccessTokenRevoked($claims->get('jti')));
        self::assertGreaterThanOrEqual(400, $send($refresh)->getStatusCode());
        $this->denied(fn () => $send(['refresh_token' => $new['refresh_token']] + $refresh));
        self::assertNotContains($claims->get('authorization_id'), array_column($links->forUser('users|123'), 'identifier'));

        $response = $server->complete($auth, $user, ['organization' => 12]);
        parse_str(parse_url($response->getHeaderLine('Location'), PHP_URL_QUERY), $result);
        $tokens = json_decode((string) $send(['code' => $result['code']] + $exchange)->getBody(), true, 16, JSON_THROW_ON_ERROR);
        foreach (['unknown', $tokens['access_token'], $tokens['access_token']] as $token) {
            $response = $server->revoke($request->withParsedBody(['client_id' => self::CLIENT, 'token' => $token]));
            self::assertSame(200, $response->getStatusCode());
        }
        $this->denied(fn () => $send(['refresh_token' => $tokens['refresh_token']] + $refresh));
    }

    private function denied(callable $fn): OAuthServerException
    {
        try {
            $fn();
            self::fail('Expected OAuth error');
        } catch (OAuthServerException $exception) {
            return $exception;
        }
    }
}
