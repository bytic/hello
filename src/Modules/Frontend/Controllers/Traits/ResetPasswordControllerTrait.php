<?php

declare(strict_types=1);

namespace ByTIC\Hello\Modules\Frontend\Controllers\Traits;

use ByTIC\Hello\Modules\Frontend\Forms\Users\ResetPasswordForm;
use ByTIC\Hello\Passwords\ResetToken;
use Nip\Form\AbstractForm;

/**
 * The page behind the link of the e-mail, for the key "password_recovery" of config/hello.php with the method "link".
 */
trait ResetPasswordControllerTrait
{
    public function index()
    {
        // The address has the token, which must not reach other sites or a cache
        $this->payload()->headers->set('Referrer-Policy', 'no-referrer');
        $this->payload()->headers->set('Cache-Control', 'no-store, private');

        $token = $this->getRequest()->query->all()['token'] ?? null;
        $user = ResetToken::findUser($this->_getUser()->getManager(), $token);
        if (!$user) {
            $this->flashRedirect(
                translator()->trans('hello-password.messages.invalid'),
                $this->Url()->assemble('frontend.recover'),
                'error',
                'recover'
            );

            return;
        }

        $form = $this->newResetPasswordForm($user);
        $form->setAction('?' . http_build_query(['token' => $token]));
        if ($form->execute()) {
            $this->flashRedirect(
                translator()->trans('hello-password.messages.success'),
                $this->Url()->assemble('frontend.login'),
                'success',
                'login'
            );

            return;
        }

        $title = translator()->trans('hello-password.labels.title');
        $this->payload()->set('headerTitle', $title);
        $this->getView()->Meta()->prependTitle($title);
        $this->forms['resetPassword'] = $form;
        $this->setLayout('login');
    }

    /**
     * Override it to use a form of the application, such as $user->getForm('resetPassword').
     */
    protected function newResetPasswordForm($user): AbstractForm
    {
        return (new ResetPasswordForm())->setModel($user);
    }

    /**
     * A user who is signed in can use the link too.
     */
    protected function checkIsAuthenticated()
    {
    }
}
