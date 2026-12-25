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
        return $client && $client->getIdentifier() === $clientIdentifier ? $client : null;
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

    public function validateClient($clientIdentifier, $clientSecret, $grantType): bool
    {
        $client = $this->getClientEntity($clientIdentifier);
        return $client instanceof Client
            && $client->supportsGrantType((string) $grantType)
            && ($client->isConfidential()
                ? $client->validateSecret((string) $clientSecret)
                : $clientSecret === null || $clientSecret === '');
    }
}
