<?php

namespace ByTIC\Hello\Tests\Models\Clients\PersonalAccess;

use ByTIC\Hello\Models\Clients\Client;
use ByTIC\Hello\Models\Clients\Clients;
use ByTIC\Hello\Models\Clients\PersonalAccess\ClientsManager;
use ByTIC\Hello\Tests\AbstractTest;
use ByTIC\Hello\Utility\ClientsHelper;
use ByTIC\Hello\Utility\ModelsHelper;
use Nip\Database\Query\Select;
use Nip\Records\Collections\Collection;

/**
 * Class ClientsManagerTest
 * @package ByTIC\Hello\Tests\Models\Clients\PersonalAccess
 */
class ClientsManagerTest extends AbstractTest
{
    public function testGetWithPersonalAccessClientId()
    {
        $client = new Client();

        ClientsHelper::personalAccessClientId(99);

        $clientsManager = \Mockery::mock(Clients::class)->makePartial();
        $clientsManager->shouldReceive('findOne')->with(99)->andReturn($client);
        ModelsHelper::useClientsManager($clientsManager);

        $getClient = ClientsManager::get();

        self::assertSame($getClient, $client);
    }

    public function testGetWithFindByRedirect()
    {
        $client = new Client();

        $clientsManager = \Mockery::mock(Clients::class)->makePartial();
        $this->expectRedirectLookup($clientsManager, new Collection([$client]));
        ModelsHelper::useClientsManager($clientsManager);

        $getClient = ClientsManager::get();

        self::assertSame($getClient, $client);
    }

    public function testGetWithCreate()
    {
        $clientsManager = \Mockery::mock(Clients::class)->makePartial();
        $clientsManager->shouldReceive('getPrimaryKey')->andReturn('id');
        $clientsManager->shouldReceive('getModel')->andReturn(Client::class);
        $this->expectRedirectLookup($clientsManager, new Collection());
        $clientsManager->shouldReceive('save');

        ModelsHelper::useClientsManager($clientsManager);

        $client = ClientsManager::get();

        self::assertInstanceOf(Client::class, $client);
    }


    /**
     * @param null|string $name
     */
    #[\PHPUnit\Framework\Attributes\DataProvider("createDataProvider")]
    public function testCreate($nameIn, $nameOut)
    {
        $clientsManager = \Mockery::mock(Clients::class)->makePartial();
        $clientsManager->shouldReceive('getPrimaryKey')->andReturn('id');
        $clientsManager->shouldReceive('getModel')->andReturn(Client::class);
        $clientsManager->shouldReceive('save');

        ModelsHelper::useClientsManager($clientsManager);
        $client = ClientsManager::create($nameIn);

        self::assertInstanceOf(Client::class, $client);
        self::assertSame($nameOut, $client->getName());
        self::assertSame(32, strlen($client->getIdentifier()));
        self::assertGreaterThan(40, strlen($client->getSecret()));
        self::assertSame('INTERNAL_API', $client->getRedirectUri());
    }

    /**
     * @return array
     */
    public static function createDataProvider()
    {
        return [
            [null, 'Personal Access Client'],
            ['', 'Personal Access Client'],
            ['test1', 'test1'],
        ];
    }

    private function expectRedirectLookup(Clients $clients, Collection $results): void
    {
        $query = new Select();
        $clients->shouldReceive('paramsToQuery')->once()->with([
            'where' => [['`redirect_uri` LIKE ?', '%' . ClientsHelper::PERSONAL_ACCESS_REDIRECT_URI . '%']],
        ])->andReturn($query);
        $clients->shouldReceive('findByQuery')->once()->with($query)->andReturn($results);
    }

    public function setUp(): void
    {
        parent::setUp();

        ClientsHelper::personalAccessClientId(null);
        ClientsManager::resetClient();
    }
}
