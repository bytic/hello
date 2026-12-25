<?php

declare(strict_types=1);

namespace ByTIC\Hello\Oauth\External;

use Closure;
use League\OAuth2\Server\RequestTypes\AuthorizationRequestInterface;
use mysqli;
use Throwable;

/** Uses the same MySQL connection as the League repositories. */
final class Authorizations
{
    public function __construct(private mysqli $db)
    {
    }

    public function transaction(Closure $operation): mixed
    {
        $this->db->begin_transaction();
        try {
            $result = $operation();
            $this->db->commit();
            return $result;
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    public function create(AuthorizationRequestInterface $request, string $resource, array $context): int
    {
        $this->db->execute_query(
            'INSERT INTO oauth_authorizations (identifier, client_id, user_id, resource, scopes, context, created_at)
             VALUES (?, ?, ?, ?, ?, ?, UTC_TIMESTAMP())',
            [
                bin2hex(random_bytes(32)), $request->getClient()->getPrimaryKey(), $request->getUser()->getIdentifier(),
                $resource, implode(' ', array_map(fn ($s) => $s->getIdentifier(), $request->getScopes())),
                json_encode($context, JSON_THROW_ON_ERROR),
            ]
        );
        return (int) $this->db->insert_id;
    }

    /** Lock before League issues tokens. A second redemption must see the first commit. */
    public function lock(string $identifier, bool $refresh): ?array
    {
        $join = $refresh
            ? 'JOIN oauth_access_tokens t ON t.authorization_id = a.id JOIN oauth_refresh_tokens k ON k.access_token_id = t.id'
            : 'JOIN oauth_auth_codes k ON k.authorization_id = a.id';
        return $this->db->execute_query(
            "SELECT a.*, c.identifier AS client, k.revoked, k.expires_at
             FROM oauth_authorizations a JOIN oauth_clients c ON c.id = a.client_id $join
             WHERE k.identifier = ? FOR UPDATE", [$identifier]
        )->fetch_assoc();
    }

    public function indexTokens(string $id, array $tokens): void
    {
        // RFC 7009 lookup without storing the credentials or parsing League's opaque refresh payload.
        $this->db->execute_query(
            'UPDATE oauth_access_tokens SET token_digest = ?, refresh_digest = ? WHERE identifier = ?',
            [hash('sha256', $tokens['access_token']),
                isset($tokens['refresh_token']) ? hash('sha256', $tokens['refresh_token']) : null, $id]
        );
        if ($this->db->affected_rows !== 1) {
            throw new \RuntimeException('Failed to persist issued token.');
        }
    }

    public function revokeToken(string $clientId, string $token): void
    {
        $digest = hash('sha256', $token);
        $this->db->execute_query(
            'UPDATE oauth_authorizations a JOIN oauth_access_tokens t ON t.authorization_id = a.id
             SET a.revoked_at = UTC_TIMESTAMP() WHERE BINARY t.client_id = ? AND a.revoked_at IS NULL
             AND (t.token_digest = ? OR t.refresh_digest = ?)', [$clientId, $digest, $digest]
        );
    }

    public function revoke(string $user, string $identifier): void
    {
        $this->db->execute_query(
            'UPDATE oauth_authorizations SET revoked_at = UTC_TIMESTAMP()
             WHERE identifier = ? AND BINARY user_id = ? AND revoked_at IS NULL', [$identifier, $user]
        );
    }

    public function forUser(string $user): array
    {
        // Expiries are stored by the ORM in the application's timezone.
        $now = date('Y-m-d H:i:s');
        return $this->db->execute_query(
            'SELECT a.identifier, a.context, a.scopes, a.created_at, c.name FROM oauth_authorizations a
             JOIN oauth_clients c ON c.id = a.client_id
             WHERE a.user_id = CAST(? AS BINARY) AND a.revoked_at IS NULL AND (
                 EXISTS (SELECT 1 FROM oauth_auth_codes k
                         WHERE k.authorization_id = a.id AND k.revoked = 0 AND k.expires_at > ?)
                 OR EXISTS (SELECT 1 FROM oauth_access_tokens t
                            LEFT JOIN oauth_refresh_tokens r ON r.access_token_id = t.id
                            WHERE t.authorization_id = a.id AND t.revoked = 0
                              AND (t.expires_at > ? OR (r.revoked = 0 AND r.expires_at > ?)))
             ) ORDER BY a.created_at DESC', [$user, $now, $now, $now]
        )->fetch_all(MYSQLI_ASSOC);
    }
}
