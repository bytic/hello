<?php

namespace ByTIC\Hello\Modules\AbstractModule\Controllers\Traits;

use ByTIC\Hello\EmailVerification\EmailVerification;
use ByTIC\Hello\Utility\ConfigHelper;

/**
 * Trait AbstractAuthenticationControllerTrait
 * @package ByTIC\Hello\Modules\AbstractModule\Controllers\Traits
 */
trait AbstractAuthenticationControllerTrait
{
    use HasAuthenticationVariablesTrait;
    use HasConnectDisplayTrait;

    protected function beforeAction()
    {
        parent::beforeAction();
        $this->checkIsAuthenticated();
    }

    protected function afterActionViewVariables()
    {
        // First, because the parent sends the layout to the view
        $this->prepareConnectPage();
        parent::afterActionViewVariables();

        $this->setAuthenticationVariablesInView();
    }

    /**
     * @param null $type
     */
    protected function checkIsAuthenticated()
    {
        if ($this->getName() != 'logout' && $this->_getUser()->authenticated()) {
            $this->doSuccessRedirect();
        }
    }

    /**
     * @param null $type
     */
    protected function doSuccessRedirect($type = null)
    {
        $this->redirectToVerifyEmail($this->_getUser());
        if ($this->getConnectDisplay() !== null) {
            $this->redirectToConnectDone();
        }

        $type = empty($type) ? $this->getName() : $type;
        $this->flashRedirect(
            $this->getModelManager()->getMessage($type . '-success'),
            $this->getRedirectURL(),
            'success',
            'index'
        );
    }

    /**
     * Somebody with the right password who still has to confirm the e-mail address is not signed in.
     *
     * @param mixed $user
     */
    protected function redirectToVerifyEmail($user): void
    {
        if (
            !is_object($user)
            || !method_exists($user, 'isBlockedByEmailValidation')
            || $user->authenticated()
            || !$user->isBlockedByEmailValidation()
        ) {
            return;
        }
        EmailVerification::resendIfExpired($user);
        $this->flashRedirect(
            translator()->trans('hello-email.messages.needed'),
            $this->verifyEmailUrl(),
            'info',
            'verify_email'
        );
    }

    protected function verifyEmailUrl(): string
    {
        return $this->Url()->assemble(
            ConfigHelper::get('email_verification.route', 'frontend.verify_email'),
            array_filter($this->getAuthenticationVariables())
        );
    }

    /**
     * @return string
     */
    protected function getRedirectURL()
    {
        $redirectVariable = $this->getAuthenticationValue('redirect');
        if (!empty($redirectVariable)) {
            $url = urldecode($redirectVariable);
            if (valid_url($url)) {
                return $url;
            }
        }
        return $this->getGenericRedirectURL();
    }

    /**
     * @return string|null
     */
    protected function getGenericRedirectURL()
    {
        $module = $this->getRequest()->getModuleName();
        return $this->Url()->assemble($module . '.logged_in', $this->getAuthenticationVariables());
    }

    /**
     * @param $action
     */
    protected function _setMeta($action)
    {
        $label = $this->getModelManager()->getLabel($action . '-title');
        $urlMethod = 'get' . ucfirst($action) . 'URL';
        $this->getView()->Breadcrumbs()->addItem($label, $this->_getUser()->getManager()->$urlMethod());

        $this->getView()->Meta()->prependTitle($label);
    }

    /**
     * @inheritdoc
     */
    protected function generateModelName()
    {
        return get_class($this->_getUser()->getManager());
    }
}
