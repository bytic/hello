<?php

declare(strict_types=1);

namespace ByTIC\Hello\Models\AuthCodes;

use ByTIC\DataObjects\Behaviors\Timestampable\TimestampableTrait;
use ByTIC\Hello\Models\AbstractBase\Behaviours\HasRedirectUri\HasRedirectUriRecordTrait;
use ByTIC\Hello\Models\AbstractBase\Behaviours\HasRevoked\HasRevokedRecordTrait;
use ByTIC\Hello\Models\AbstractToken\AbstractToken;
use League\OAuth2\Server\Entities\Traits\EntityTrait;
use League\OAuth2\Server\Entities\AuthCodeEntityInterface;

/**
 * Class Token
 * @package ByTIC\Auth\Models\AuthCodes
 */
class AuthCode extends AbstractToken implements AuthCodeEntityInterface
{
    use EntityTrait;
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
        $return['scopes'] = implode(' ', array_map(function ($scope) {
            return $scope->getIdentifier();
        }, $this->getScopes()));
        return $return;
    }

}
