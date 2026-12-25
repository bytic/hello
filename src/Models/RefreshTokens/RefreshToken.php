<?php

declare(strict_types=1);

namespace ByTIC\Hello\Models\RefreshTokens;

use ByTIC\Hello\Models\AbstractBase\Behaviours\HasExpireDate\HasExpireDateRecordTrait;
use ByTIC\Hello\Models\AbstractBase\Behaviours\HasRevoked\HasRevokedRecordTrait;
use ByTIC\Hello\Utility\ModelsHelper;
use League\OAuth2\Server\Entities\AccessTokenEntityInterface;
use League\OAuth2\Server\Entities\RefreshTokenEntityInterface;
use League\OAuth2\Server\Entities\Traits\RefreshTokenTrait;

class RefreshToken extends \Nip\Records\Record implements RefreshTokenEntityInterface
{
    use RefreshTokenTrait;
    use HasRevokedRecordTrait;
    use HasExpireDateRecordTrait;

    public function getIdentifier(): string
    {
        return (string) $this->getAttribute('identifier');
    }

    public function setIdentifier($identifier): void
    {
        $this->setAttribute('identifier', $identifier);
    }

    public function setAccessToken(AccessTokenEntityInterface $accessToken): void
    {
        $this->accessToken = $accessToken;
        $this->setAttribute('access_token_id', $accessToken->getPrimaryKey());
    }

    public function getAccessToken(): AccessTokenEntityInterface
    {
        return $this->accessToken ??= ModelsHelper::accessTokens()->findOne($this->getAttribute('access_token_id'));
    }
}
