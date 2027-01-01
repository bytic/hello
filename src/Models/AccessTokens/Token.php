<?php

declare(strict_types=1);

namespace ByTIC\Hello\Models\AccessTokens;

use ByTIC\Hello\Models\AbstractToken\AbstractToken;
use ByTIC\Hello\Utility\ModelsHelper;
use League\OAuth2\Server\Entities\AccessTokenEntityInterface;
use League\OAuth2\Server\Entities\Traits\AccessTokenTrait;

/**
 * Class Token
 * @package ByTIC\Auth\Models\AccessTokens
 *
 * @property string $revoked
 */
class Token extends AbstractToken implements AccessTokenEntityInterface
{
    use AccessTokenTrait {
        convertToJWT as private personalJwt;
    }

    private ?array $external = null;

    public function setExternalClaims(string $issuer, string $resource, array $claims): void
    {
        $this->external = [$issuer, $resource, $claims];
    }

    private function convertToJWT(): \Lcobucci\JWT\Token
    {
        if ($this->external === null) {
            return $this->personalJwt();
        }
        [$issuer, $resource, $claims] = $this->external;
        $this->initJwtConfiguration();
        $now = new \DateTimeImmutable();
        $builder = $this->jwtConfiguration->builder()->withHeader('typ', 'at+jwt')
            ->issuedBy($issuer)->permittedFor($resource)->relatedTo($this->getUserIdentifier())
            ->identifiedBy($this->getIdentifier())->issuedAt($now)->canOnlyBeUsedAfter($now)
            ->expiresAt($this->getExpiryDateTime());
        foreach ($claims as $key => $value) {
            $builder = $builder->withClaim($key, $value);
        }
        return $builder->getToken($this->jwtConfiguration->signer(), $this->jwtConfiguration->signingKey());
    }

    /**
     * @inheritDoc
     */
    public function getIdentifier(): string
    {
        return (string) $this->getAttribute('identifier');
    }

    public function setIdentifier($identifier): void
    {
        $this->setPropertyValue('identifier', (string) $identifier);
    }

    /**
     * @param $scopes
     */
    public function setScopes($scopes)
    {
        if (is_string($scopes)) {
            $this->addScopesFromString($scopes);
            return;
        }
        // A token without scopes can have NULL in the database
        $this->scopes = $scopes ?? [];
    }

    /**
     * @param $scopes
     */
    public function addScopesFromString($scopes)
    {
        $scopes = array_filter(explode(',', $scopes));
        foreach ($scopes as $key => $scope) {
            $scopes[$key] = ModelsHelper::scopes()->getScopeEntityByIdentifier($scope);
        }
        $this->addScopes($scopes);
    }

    /**
     * @param $scopes
     */
    public function addScopes($scopes)
    {
        foreach ($scopes as $scope) {
            $this->addScope($scope);
        }
    }
}
