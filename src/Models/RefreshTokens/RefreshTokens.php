<?php

declare(strict_types=1);

namespace ByTIC\Hello\Models\RefreshTokens;

use ByTIC\Hello\Models\AbstractBase\Behaviours\HasIdentifier\HasIdentifierRecordsTrait;
use League\OAuth2\Server\Entities\RefreshTokenEntityInterface;
use League\OAuth2\Server\Exception\UniqueTokenIdentifierConstraintViolationException;
use League\OAuth2\Server\Repositories\RefreshTokenRepositoryInterface;

/**
 * Class Tokens
 * @package ByTIC\Auth\Models\RefreshTokens
 *
 * @method RefreshToken getNew()
 */
class RefreshTokens extends \Nip\Records\RecordManager implements RefreshTokenRepositoryInterface
{
    use \ByTIC\Hello\Models\AbstractBase\Behaviours\HasRevoked\HasRevokedRecordsTrait;
    use HasIdentifierRecordsTrait;

    public const TABLE = 'oauth_refresh_tokens';

    /**
     * Creates a new refresh token
     *
     * @return RefreshTokenEntityInterface
     */
    public function getNewRefreshToken(): ?RefreshTokenEntityInterface
    {
        return $this->getNew();
    }

    /**
     * Create a new refresh token_name.
     *
     * @param RefreshTokenEntityInterface $refreshTokenEntity
     * @throws UniqueTokenIdentifierConstraintViolationException
     */
    public function persistNewRefreshToken(RefreshTokenEntityInterface $refreshTokenEntity): void
    {
        $refreshTokenEntity->created = date('Y-m-d H:i:s');
        $refreshTokenEntity->insert();
    }

    /**
     * Revoke the refresh token.
     *
     * @param string $tokenId
     */
    public function revokeRefreshToken($tokenId): void
    {
        $record = $this->findByIdentifierOrFail($tokenId);
        $record->setRevoked(true);
        $record->save();
    }

    /**
     * Check if the refresh token has been revoked.
     *
     * @param string $tokenId
     *
     * @return bool Return true if this token has been revoked
     */
    public function isRefreshTokenRevoked($tokenId): bool
    {
        $token = $this->findOneByField('identifier', $tokenId);
        return !$token || $token->isRevoked();
    }

    /** @noinspection PhpMissingParentCallCommonInspection
     * @inheritDoc
     */
    protected function generateTable()
    {
        return self::TABLE;
    }
}
