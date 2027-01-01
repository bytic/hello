<?php

namespace ByTIC\Hello;

use ByTIC\Hello\EmailVerification\EmailVerification;
use ByTIC\Hello\Notifications\UserNotifications;
use ByTIC\Hello\Oauth\Routes\RouteRegistrar;
use ByTIC\Hello\Oauth\ServiceProvider\Traits\AuthorizationServerTrait;
use ByTIC\Hello\Oauth\ServiceProvider\Traits\RepositoriesTrait;
use ByTIC\Hello\Utility\ModelsHelper;
use League\OAuth2\Server\AuthorizationServer;
use Nip\Container\ServiceProviders\Providers\AbstractSignatureServiceProvider;
use Nip\Container\ServiceProviders\Providers\BootableServiceProviderInterface;
use Symfony\Component\Security\Http\Event\CheckPassportEvent;

/**
 * Class HelloServiceProvider
 * @package ByTIC\Auth
 */
class HelloServiceProvider extends AbstractSignatureServiceProvider implements BootableServiceProviderInterface
{
    use RepositoriesTrait;
    use AuthorizationServerTrait;

    /**
     * @inheritdoc
     */
    public function register()
    {
        $this->registerRepositories();
        $this->registerAuthorizationServer();
    }

    /**
     * @inheritdoc
     */
    public function provides()
    {
        $return = ['hello.server', AuthorizationServer::class];

        $return = $this->appendRepositoriesToProvide($return);
        $return = $this->appendCryptKeysToProvide($return);
        return $return;
    }

    /**
     * @inheritDoc
     */
    public function boot()
    {
        $router = $this->getContainer()->get('router');
        (new RouteRegistrar($router))->all();

        $this->registerResources();
        $this->registerMigrations();
        UserNotifications::register();
        if (EmailVerification::isEnabled()) {
            EmailVerification::watch(ModelsHelper::users());
            // After the check of the password
            $this->authEventDispatcher()->addListener(
                CheckPassportEvent::class,
                static fn (CheckPassportEvent $event) => EmailVerification::checkPassport($event),
                -512
            );
        }
    }

    /**
     * Without the service "events", bytic/auth has a dispatcher of its own.
     *
     * @return \Symfony\Component\EventDispatcher\EventDispatcherInterface
     */
    protected function authEventDispatcher()
    {
        $container = $this->getContainer();

        return $container->has('events') ? $container->get('events') : $container->get('auth')->eventDispatcher();
    }

    protected function registerMigrations()
    {
        $container = $this->getContainer();
        if ($container->has('migrations.migrator') === false) {
            return;
        }
        $container->get('migrations.migrator')->path(dirname(__DIR__) . '/migrations/');
    }

    protected function registerResources()
    {
        $container = $this->getContainer();
        if ($container->has('translation.languages') === false) {
            return;
        }
        $languages = $container->get('translation.languages');
        $folder = dirname(__DIR__) . '/resources/lang/';

        $translator = $container->get('translator');

        foreach ($languages as $language) {
            $path = $folder . $language;
            if (is_dir($path)) {
                // First, so that the application can change a text in its own files
                method_exists($translator, 'prependResource')
                    ? $translator->prependResource('php', $path, $language)
                    : $translator->addResource('php', $path, $language);
            }
        }
    }
}
