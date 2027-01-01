<?php

declare(strict_types=1);

namespace ByTIC\Hello\Tests\Modules\Frontend\Controllers\Traits;

use ByTIC\Hello\Modules\Frontend\Controllers\Traits\OAuthControllerTrait;
use ByTIC\Hello\Tests\AbstractTest;
use Bytic\Session\SessionManager;
use Bytic\Session\SessionServiceProvider;
use Bytic\Session\Utility\Session;
use Mockery;
use Nip\Container\Container;
use Nip\Controllers\ViewController;
use Nip\Http\Request;
use Nip\Http\Request\PsrRequest;
use Symfony\Component\HttpFoundation\Session\Session as SymfonySession;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;

class OAuthControllerTraitTest extends AbstractTest
{
    protected function setUp(): void
    {
        parent::setUp();

        $manager = Mockery::mock(SessionManager::class);
        $manager->shouldReceive('getSession')->andReturn(new SymfonySession(new MockArraySessionStorage()));
        Container::getInstance()->set(SessionServiceProvider::SESSION_SERVICE, $manager);
    }

    public function testVariablesComeBackFromTheSession()
    {
        self::assertSame(['redirect' => '/own'], $this->controller([])->variables());

        Session::set('oauth_variables', ['redirect' => '/event']);

        self::assertSame(['redirect' => '/event'], $this->controller([])->variables());
        self::assertSame(['redirect' => '/own'], $this->controller(['provider' => 'google'])->variables());
    }

    private function controller(array $query)
    {
        $controller = new class extends OAuthControllerParent {
            use OAuthControllerTrait;

            public function variables(): array
            {
                return $this->generateAuthenticationVariables();
            }
        };
        $controller->setRequest(new PsrRequest(new Request($query)));

        return $controller;
    }
}

/**
 * The part of the controller of an application that the trait extends.
 */
class OAuthControllerParent extends ViewController
{
    protected function generateAuthenticationVariables()
    {
        return ['redirect' => '/own'];
    }
}
