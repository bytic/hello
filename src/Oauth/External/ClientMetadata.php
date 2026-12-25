<?php

declare(strict_types=1);

namespace ByTIC\Hello\Oauth\External;

use ByTIC\Hello\Models\Clients\Client;
use Closure;
use League\OAuth2\Server\Entities\ClientEntityInterface;
use League\OAuth2\Server\Repositories\ClientRepositoryInterface;
use mysqli;
use Psr\SimpleCache\CacheInterface;

/** Public clients identified by a configured HTTPS client metadata document. */
final class ClientMetadata implements ClientRepositoryInterface
{
    /** @param array<string,list<string>> $allowed Exact document URL => approved callbacks.
     *  @param Closure(string):array $fetch HTTPS JSON loader, redirects disabled.
     */
    public function __construct(
        private mysqli $db,
        private array $allowed,
        private Closure $fetch,
        private CacheInterface $cache,
    ) {
    }

    public function getClientEntity($clientIdentifier): ?ClientEntityInterface
    {
        $callbacks = $this->allowed[$clientIdentifier] ?? [];
        if (!$callbacks || !self::https($clientIdentifier) || strlen($clientIdentifier) > 255) {
            return null;
        }
        $key = 'oauth_cimd_' . hash('sha256', $clientIdentifier);
        $cached = $this->cache->get($key);
        $doc = $cached ?? ($this->fetch)($clientIdentifier);
        $methods = $doc['token_endpoint_auth_methods_supported'] ?? [$doc['token_endpoint_auth_method'] ?? null];
        $name = $doc['client_name'] ?? null;
        $redirects = $doc['redirect_uris'] ?? null;
        $grants = $doc['grant_types'] ?? ['authorization_code'];
        $responses = $doc['response_types'] ?? ['code'];
        if (($doc['client_id'] ?? null) !== $clientIdentifier || !is_string($name) || trim($name) === ''
            || strlen($name) > 255 || !is_array($redirects) || !is_array($methods)
            || !in_array('none', $methods, true) || !is_array($grants) || !in_array('authorization_code', $grants, true)
            || !is_array($responses) || !in_array('code', $responses, true)) {
            return null;
        }
        $uris = array_values(array_filter($callbacks, static fn ($uri) =>
            is_string($uri) && self::https($uri) && in_array($uri, $redirects, true)
        ));
        if (!$uris) {
            return null;
        }
        if ($cached === null) {
            $this->cache->set($key, $doc, 300);
        }

        $types = in_array('refresh_token', $grants, true) ? 'authorization_code,refresh_token' : 'authorization_code';
        $json = json_encode($uris, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
        $row = $this->db->execute_query(
            'SELECT * FROM oauth_clients WHERE identifier = ?', [$clientIdentifier]
        )->fetch_assoc();
        if (!$row) {
            $this->db->execute_query(
                "INSERT INTO oauth_clients (identifier, name, secret, redirect_uri, grant_types, is_confidential, created)
                 VALUES (?, ?, '', ?, ?, 0, UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE id = id",
                [$clientIdentifier, $name, $json, $types]
            );
            $row = $this->db->execute_query('SELECT * FROM oauth_clients WHERE identifier = ?', [$clientIdentifier])->fetch_assoc();
        }
        // Never reinterpret a pre-existing confidential client as public.
        if (!$row || $row['identifier'] !== $clientIdentifier || (int) $row['is_confidential'] !== 0) {
            return null;
        }
        if ($row['name'] !== $name || $row['redirect_uri'] !== $json || $row['grant_types'] !== $types) {
            $this->db->execute_query(
                'UPDATE oauth_clients SET name=?, redirect_uri=?, grant_types=?, updated=UTC_TIMESTAMP() WHERE id=? AND is_confidential=0',
                [$name, $json, $types, $row['id']]
            );
        }
        $client = new Client();
        $client->setAttribute('id', $row['id']);
        $client->setAttribute('is_confidential', 0);
        $client->setSecret('');
        $client->setIdentifier($clientIdentifier);
        $client->setName($name);
        $client->setGrants(explode(',', $types));
        $client->setAttribute('redirect_uri', $json);
        return $client;
    }

    public function validateClient($clientIdentifier, $clientSecret, $grantType): bool
    {
        return ($clientSecret === null || $clientSecret === '')
            && $this->getClientEntity($clientIdentifier)?->supportsGrantType((string) $grantType) === true;
    }

    private static function https(string $url): bool
    {
        return filter_var($url, FILTER_VALIDATE_URL) !== false && str_starts_with($url, 'https://')
            && parse_url($url, PHP_URL_USER) === null && parse_url($url, PHP_URL_FRAGMENT) === null
            && parse_url($url, PHP_URL_PATH) !== null;
    }
}
