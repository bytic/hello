<?php

declare(strict_types=1);

namespace ByTIC\Hello\Models\AuthCodes;

use ByTIC\DataObjects\Behaviors\Timestampable\TimestampableTrait;
use ByTIC\Hello\Models\AbstractBase\Behaviours\HasRedirectUri\HasRedirectUriRecordTrait;
use ByTIC\Hello\Models\AbstractBase\Behaviours\HasRevoked\HasRevokedRecordTrait;
use ByTIC\Hello\Models\AbstractToken\AbstractToken;
use League\OAuth2\Server\Entities\ClientEntityInterface;
use League\OAuth2\Server\Entities\AuthCodeEntityInterface;

/**
 * Class Token
 * @package ByTIC\Auth\Models\AuthCodes
 */
class AuthCode extends AbstractToken implements AuthCodeEntityInterface
{
    public function setIdentifier($identifier): void
    {
        $this->setAttribute('identifier', $identifier);
    }

    public function getIdentifier(): string
    {
        return (string) $this->getAttribute('identifier');
    }

    // Unlike access tokens, auth codes hold the numeric FK to oauth_clients.id.
    public function setClient(ClientEntityInterface $client): void
    {
        $this->setAttribute('client_id', $client->getPrimaryKey());
        $this->client = $client;
    }

    public function setScopes($scopes): void
    {
        foreach (array_filter(explode(' ', (string) $scopes)) as $identifier) {
            $scope = \ByTIC\Hello\Utility\ModelsHelper::scopes()->getScopeEntityByIdentifier($identifier);
            if ($scope) {
                $this->addScope($scope);
            }
        }
    }

    public function setClientId($id): void
    {
        $this->setAttribute('client_id', $id);
    }

    use HasRedirectUriRecordTrait;
    use HasRevokedRecordTrait;
    use TimestampableTrait;

    /**
     * @var string
     */
    static protected $createTimestamps = ['created_at'];

    /**
     * @var string
     */
    static protected $updateTimestamps = [];

    public function getRedirectUri(): ?string
    {
        // An authorization code binds one exact URI, which may itself contain commas.
        return $this->getRawRedirectUri();
    }

    public function setRedirectUri($uri): void
    {
        $this->storeRedirectUri($uri);
    }

    /**
     * Get the attributes that have been changed since last sync.
     *
     * @param null $fields
     */
    public function getDirty($fields = null): array
    {
        $return = parent::getDirty($fields);
        if (array_key_exists('scopes', $return) || !$this->getAttribute('id')) {
            $return['scopes'] = implode(' ', array_map(fn ($scope) => $scope->getIdentifier(), $this->getScopes()));
        }
        return $return;
    }

}
