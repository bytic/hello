<?php

namespace ByTIC\Hello\Oauth\Routes;

use ByTIC\Hello\Modules\Oauth\Controllers\KeysController;
use Nip\Router\Route\Route;
use Nip\Router\RouteCollection;
use Nip\Router\Router;

/**
 * Class RouteRegistrar
 * @package ByTIC\Hello\Oauth\Routes
 */
class RouteRegistrar
{
    /**
     * @var Router
     */
    protected $router;

    /**
     * @var RouteCollection
     */
    protected $routes;

    /**
     * RouteRegistrar constructor.
     * @param Router $router
     */
    public function __construct(Router $router)
    {
        $this->router = $router;
        $this->routes = $this->router->getRoutes();
    }

    public function all()
    {
        $this->forKeys();
    }

    protected function forKeys()
    {
        $route = new Route("/oauth/keys", ["controller" => KeysController::class, "action" => "index"]);
        $route->setName('oauth.keys');

        // First, and with the names of the others: prependRoute() fails if one is a plain route of Symfony
        $others = $this->routes->all();
        $this->routes->add('oauth.keys', $route);
        foreach ($others as $name => $other) {
            $this->routes->add($name, $other);
        }
    }
}
