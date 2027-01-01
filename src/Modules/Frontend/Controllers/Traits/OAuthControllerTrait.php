<?php

declare(strict_types=1);

namespace ByTIC\Hello\Modules\Frontend\Controllers\Traits;

use ByTIC\Hello\Models\Users\Logins\Traits\LoginTrait;
use Bytic\Session\Utility\Session;
use Exception;
use ByTIC\Hello\Library\Hybridauth\Hybridauth;
use Nip\Controllers\Traits\AbstractControllerTrait;
use Nip\Records\Locator\ModelLocator;

/**
 * Trait OAuthControllerTrait
 * @package ByTIC\Hello\Modules\Frontend\Controllers\Traits
 */
trait OAuthControllerTrait
{
    use AbstractControllerTrait;

    public function index()
    {
        $this->tryHybridauthAuthenticate();
    }

    public function with()
    {
        $this->tryHybridauthAuthenticate();
    }

    public function link()
    {
        $providerName = $this->getRequest()->get('provider');
        $userProfile = Hybridauth::instance()->authenticate($providerName);

        $user = $this->_getUser();
        $user->first_name = $userProfile->firstName;
        $user->last_name = $userProfile->lastName;
        $user->email = $userProfile->email;
        $this->trustProviderEmail($user, $userProfile);

        $this->payload()->set('headerTitle', ModelLocator::get('users')->getLabel('o_auth_link.title'));

        foreach (['login', 'register'] as $userAction) {
            $form = $user->getForm($userAction);

            if ($form->execute()) {
                /** @var LoginTrait $userLogin */
                ModelLocator::get('users-logins')
                    ->createForProvider($providerName, $user, $userProfile);

                $this->doSuccessRedirect($userAction);
            }
            $this->redirectToVerifyEmail($form->getModel());
            $this->forms[$userAction] = $form;
        }

        $this->_setMeta('login');
    }

    /**
     * The provider sends the user back to an address without our variables, so they are kept in the session.
     *
     * @return array
     */
    protected function generateAuthenticationVariables()
    {
        $variables = parent::generateAuthenticationVariables();
        if ($this->getRequest()->get('provider')) {
            return $variables;
        }

        return Session::get('oauth_variables') ?: $variables;
    }

    protected function tryHybridauthAuthenticate()
    {
        $providerName = $this->getRequest()->get('provider');
        if ($providerName) {
            Session::set('oauth_provider', $providerName);
            Session::set('oauth_variables', $this->getAuthenticationVariables());
        }

        $providerName = Session::get('oauth_provider');
        if (!$providerName) {
            $this->redirect($this->Url()->assemble('frontend.login'));
        }

        $userProfile = Hybridauth::instance()->authenticate($providerName);

        $this->getView()->setBlock('content', 'oauth/with');
        if ($userProfile instanceof Exception) {
            $this->payload()->set('exception', $userProfile);
            return;
        }

        if (empty($userProfile->email)) {
            $this->payload()->set('exception', new Exception('No email provided by OAuth provider'));
            return;
        }
        if (empty($userProfile->identifier)) {
            $this->payload()->set('exception', new Exception('No identifier provided by OAuth provider'));
            return;
        }

        $userExist = ModelLocator::get('users-logins')->getUserByProvider($providerName, $userProfile->identifier);

        if (!$userExist) {
            $this->redirect(
                $this->Url()->assemble(
                    'frontend.o_auth.link',
                    array_merge(
                        $this->getAuthenticationVariables(),
                        ['provider' => $providerName, 'redirect' => $this->getRedirectURL()]
                    )
                )
            );
        }

        $this->trustProviderEmail($userExist, $userProfile);
        $userExist->doAuthentication();
        $this->redirectToVerifyEmail($userExist);
        $this->doSuccessRedirect();
    }

    /**
     * Some providers give the address that they checked, and others only say that they did.
     */
    private function trustProviderEmail($user, $userProfile): void
    {
        $verified = $userProfile->emailVerified ?? null;
        $email = true === $verified ? $userProfile->email : $verified;
        if (method_exists($user, 'trustEmail') && is_string($email)) {
            $user->trustEmail($email);
        }
    }
}
