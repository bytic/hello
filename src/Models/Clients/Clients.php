<?php

declare(strict_types=1);

namespace ByTIC\Hello\Models\Clients;

use ByTIC\Hello\Clients\Actions\FindClientByRedirect;
use League\OAuth2\Server\Entities\ClientEntityInterface;
use League\OAuth2\Server\Repositories\ClientRepositoryInterface;
use Nip\Records\Collections\Collection;

/**
 * Class Tokens
 * @package ByTIC\Hello\Models\Clients
 *
 * @method Client getNew()
 * @method Client findOneByIdentifier(string $clientIdentifier)
 * @method Client findOne(string $clientIdentifier)
 *
 */
class Clients extends \Nip\Records\RecordManager implements ClientRepositoryInterface
{

    /**
     * {@inheritdoc}
     */
    public function getClientEntity($clientIdentifier): ?ClientEntityInterface
    {
        $client = $this->findOneByIdentifier($clientIdentifier);

//        if (!$client || !$client->handlesGrant($grantType)) {
//            return;
//        }
//
//        if ($mustValidateSecret && !$client->validateSecret($clientSecret)) {
//            return;
//        }
        return $client ?: null;
    }

    public function findByRedirect(string $uri)
    {
        return FindClientByRedirect::for($uri)->fetch();
    }

    /** @noinspection PhpMissingParentCallCommonInspection
     * @inheritDoc
     */
    protected function generateTable()
    {
        return 'oauth_clients';
    }

    /**
     * @inheritDoc
     * @TODO add some validation logic
     */
    public function validateClient($clientIdentifier, $clientSecret, $grantType): bool
    {
        return true;
    }
}
