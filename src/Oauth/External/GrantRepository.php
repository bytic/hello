<?php

declare(strict_types=1);

namespace ByTIC\Hello\Oauth\External;

use ByTIC\Hello\Utility\ModelsHelper;
use Closure;
use League\OAuth2\Server\Entities\AccessTokenEntityInterface;
use League\OAuth2\Server\Entities\AuthCodeEntityInterface;
use League\OAuth2\Server\Entities\ClientEntityInterface;
use League\OAuth2\Server\Entities\RefreshTokenEntityInterface;
use League\OAuth2\Server\Exception\OAuthServerException;
use League\OAuth2\Server\Repositories\AccessTokenRepositoryInterface;
use League\OAuth2\Server\Repositories\AuthCodeRepositoryInterface;
use League\OAuth2\Server\Repositories\RefreshTokenRepositoryInterface;

/** Per-exchange adapter. League supplies the decrypted code or refresh ID to the revocation check. */
final class GrantRepository implements AuthCodeRepositoryInterface, AccessTokenRepositoryInterface, RefreshTokenRepositoryInterface
{
    private array $grant;
    private array $claims;
    private string $issuedId;
    private bool $replayed = false;

    /** @param Closure(string,array):?array $resolveClaims Return null if the authorization is no longer permitted. */
    public function __construct(
        private Authorizations $authorizations,
        private string $issuer,
        private string $resource,
        private string $clientId,
        private Closure $resolveClaims,
        private ?int $authorizationId = null,
    ) {
    }

    public function getNewAuthCode(): AuthCodeEntityInterface
    {
        return ModelsHelper::getRepository(AuthCodeRepositoryInterface::class)->getNewAuthCode();
    }

    public function persistNewAuthCode(AuthCodeEntityInterface $authCodeEntity): void
    {
        $authCodeEntity->setAttribute('authorization_id', $this->authorizationId);
        ModelsHelper::getRepository(AuthCodeRepositoryInterface::class)->persistNewAuthCode($authCodeEntity);
    }

    public function isAuthCodeRevoked($codeId): bool
    {
        return !$this->loadGrant($codeId, false);
    }

    public function revokeAuthCode($codeId): void
    {
        ModelsHelper::getRepository(AuthCodeRepositoryInterface::class)->revokeAuthCode($codeId);
    }

    public function getNewRefreshToken(): ?RefreshTokenEntityInterface
    {
        return ModelsHelper::getRepository(RefreshTokenRepositoryInterface::class)->getNewRefreshToken();
    }

    public function persistNewRefreshToken(RefreshTokenEntityInterface $refreshTokenEntity): void
    {
        ModelsHelper::getRepository(RefreshTokenRepositoryInterface::class)->persistNewRefreshToken($refreshTokenEntity);
    }

    public function isRefreshTokenRevoked($tokenId): bool
    {
        return !$this->loadGrant($tokenId, true);
    }

    public function revokeRefreshToken($tokenId): void
    {
        ModelsHelper::getRepository(RefreshTokenRepositoryInterface::class)->revokeRefreshToken($tokenId);
    }

    private function loadGrant(string $identifier, bool $refresh): bool
    {
        $row = $this->authorizations->lock($identifier, $refresh);
        if (!$row || $row['revoked_at'] !== null || $row['resource'] !== $this->resource
            || $row['client'] !== $this->clientId || !$row['expires_at'] || strtotime($row['expires_at']) <= time()) {
            return false;
        }
        if ($row['revoked']) {
            if ($refresh) {
                $this->replayed = true;
                $this->authorizations->revoke($row['user_id'], $row['identifier']);
            }
            return false;
        }
        $context = json_decode($row['context'], true, 32, JSON_THROW_ON_ERROR);
        $claims = ($this->resolveClaims)($row['user_id'], $context);
        if ($claims === null) {
            return false;
        }
        $this->grant = $row;
        $this->claims = $claims;
        return true;
    }

    public function wasReplayed(): bool
    {
        return $this->replayed;
    }

    public function getNewToken(ClientEntityInterface $clientEntity, array $scopes, $userIdentifier = null): AccessTokenEntityInterface
    {
        $scope = implode(' ', array_map(fn ($s) => $s->getIdentifier(), $scopes));
        if ($userIdentifier !== $this->grant['user_id'] || $this->grant['scopes'] !== $scope) {
            throw OAuthServerException::invalidGrant();
        }
        $token = ModelsHelper::accessTokens()->getNewToken($clientEntity, $scopes, $userIdentifier);
        $token->setAttribute('authorization_id', $this->grant['id']);
        $token->setExternalClaims($this->issuer, $this->resource, [
            'client_id' => $this->clientId,
            'authorization_id' => $this->grant['identifier'],
            'scope' => $scope,
        ] + $this->claims);
        return $token;
    }

    public function persistNewAccessToken(AccessTokenEntityInterface $accessTokenEntity): void
    {
        ModelsHelper::accessTokens()->persistNewAccessToken($accessTokenEntity);
        $this->issuedId = $accessTokenEntity->getIdentifier();
    }

    public function issuedId(): string
    {
        return $this->issuedId;
    }

    public function isAccessTokenRevoked($tokenId): bool
    {
        return ModelsHelper::accessTokens()->isAccessTokenRevoked($tokenId);
    }

    public function revokeAccessToken($tokenId): void
    {
        ModelsHelper::accessTokens()->revokeAccessToken($tokenId);
    }
}
