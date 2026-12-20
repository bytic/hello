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
    use AccessTokenTrait;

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
        $this->scopes = $scopes;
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
