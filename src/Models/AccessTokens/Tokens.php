<?php

namespace ByTIC\Hello\Models\AccessTokens;

use ByTIC\Hello\Models\AbstractToken\AbstractTokens;
use ByTIC\Hello\Models\Clients\Client;
use ByTIC\Hello\Models\Clients\Clients;
use ByTIC\Hello\Models\Users\Traits\UserTrait;
use Carbon\Carbon;
use League\OAuth2\Server\Entities\AccessTokenEntityInterface;
use League\OAuth2\Server\Entities\ClientEntityInterface;
use League\OAuth2\Server\Entities\ScopeEntityInterface;
use League\OAuth2\Server\Entities\TokenInterface;
use League\OAuth2\Server\Exception\UniqueTokenIdentifierConstraintViolationException;
use League\OAuth2\Server\Repositories\AccessTokenRepositoryInterface;
use Nip\Records\Collections\Collection;

/**
 * Class Tokens
 * @package ByTIC\Auth\Models\Tokens
 *
 * @method Token getNew()
 */
class Tokens extends AbstractTokens implements AccessTokenRepositoryInterface
{
    /**
     * Create a new access token
     *
     * @param ClientEntityInterface $clientEntity
     * @param ScopeEntityInterface[] $scopes
     * @param mixed $userIdentifier
     *
     * @return AccessTokenEntityInterface|Token
     */
    public function getNewToken(ClientEntityInterface $clientEntity, array $scopes, $userIdentifier = null): AccessTokenEntityInterface
    {
        $token = $this->getNew();
        $token->populateFromClient($clientEntity);
        $token->setUserIdentifier($userIdentifier);
        $token->addScopes($scopes);
        return $token;
    }

    /**
     * Persists a new access token to permanent storage.
     *
     * @param AccessTokenEntityInterface|Token $accessTokenEntity
     *
     * @throws UniqueTokenIdentifierConstraintViolationException
     */
    public function persistNewAccessToken(AccessTokenEntityInterface $accessTokenEntity): void
    {
        $accessTokenEntity->name ??= '';
        $accessTokenEntity->created ??= date('Y-m-d H:i:s');
        $accessTokenEntity->setAttribute('revoked', 0);
        $accessTokenEntity->insert();
    }

    /**
     * Revoke an access token.
     *
     * @param string $tokenId
     */
    public function revokeAccessToken($tokenId): void
    {
        $token = $this->getByIdentifier($tokenId);
        if (!($token instanceof Token)) {
            return;
        }
        $token->revoked = true;
        $token->save();
    }

    /**
     * Check if the access token has been revoked.
     *
     * @param string $tokenId
     *
     * @return bool Return true if this token has been revoked
     */
    public function isAccessTokenRevoked($tokenId): bool
    {
        $token = $this->getByIdentifier($tokenId);
        if ($token instanceof TokenInterface) {
            return $token->revoked;
        }
        return true;
    }

    /**
     * @param UserTrait $user
     * @param Client $client
     * @return Collection|Token[]
     */
    public function getValidUserTokens($user, $client)
    {
        $params = [];
        $params['where'] = [
            ['user_id = ?', $user->getIdentifier()],
            ['client_id = ?', $client->getIdentifier()],
            ['revoked = ?', 0],
            ['expires_at > ?', Carbon::now()->toDateTimeString()],
        ];
        return $this->findByParams($params);
    }

    /**
     * @param $tokenId
     * @return Token|null
     */
    public function getByIdentifier($tokenId)
    {
        $collection = $this->findByField('identifier', $tokenId);
        return $collection->current();
    }

    public function getQueryModelData($model)
    {
        $data = parent::getQueryModelData($model);
        if (isset($data['scopes']) && is_array($data['scopes'])) {
            $data['scopes'] = implode(',', array_map(static fn ($scope) => $scope->getIdentifier(), $data['scopes']));
        }
        return $data;
    }

    protected function initRelations()
    {
        parent::initRelations();
        $this->belongsTo('Client', ['class' => Clients::class, 'fk' => 'client_id', 'withPK' => 'identifier']);
    }

    /** @noinspection PhpMissingParentCallCommonInspection
     * @inheritDoc
     */
    protected function generateTable()
    {
        return 'oauth_access_tokens';
    }
}
