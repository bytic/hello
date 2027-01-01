<?php

declare(strict_types=1);

namespace ByTIC\Hello\Modules\Frontend\Controllers\Traits;

use ByTIC\Hello\EmailVerification\EmailVerification;

/**
 * The page behind the link to confirm an e-mail address, which also sends another link.
 */
trait VerifyEmailControllerTrait
{
    public function index()
    {
        // The address has the token, which must not reach other sites or a cache
        $this->payload()->headers->set('Referrer-Policy', 'no-referrer');
        $this->payload()->headers->set('Cache-Control', 'no-store, private');

        if (!EmailVerification::isEnabled()) {
            $this->redirect($this->Url()->assemble('frontend.login'));

            return;
        }

        $users = $this->_getUser()->getManager();
        $isPost = $this->getRequest()->isMethod('POST');
        $token = $this->getRequest()->query->all()['token'] ?? null;
        $user = null;
        if (null !== $token) {
            $user = EmailVerification::findUser($users, $token);
            if (!$user) {
                $this->flashVerifyEmail('invalid', 'error');

                return;
            }
            // Only with the button, because some mailboxes open the links of every e-mail
            if ($isPost) {
                if (!EmailVerification::confirm($user)) {
                    $this->flashVerifyEmail('invalid', 'error');

                    return;
                }
                $this->flashRedirect(
                    translator()->trans('hello-email.messages.confirmed'),
                    $this->Url()->assemble('frontend.login'),
                    'success',
                    'login'
                );

                return;
            }
        } elseif ($isPost) {
            $email = $this->getRequest()->request->all()['email'] ?? null;
            $found = is_string($email) && '' !== trim($email) ? $users->findOneByEmail(trim($email)) : null;
            if ($found) {
                EmailVerification::resend($found);
            }
            // The same for any address, so that nobody learns who has an account
            $this->flashVerifyEmail('sent', 'success');

            return;
        }

        $title = translator()->trans('hello-email.labels.title');
        $this->payload()->set('headerTitle', $title);
        $this->payload()->set('verifyEmailUser', $user);
        $this->payload()->set('verifyEmailToken', $token);
        $this->payload()->set('verifyEmailAddress', $this->_getUser()->authenticated() ? $this->_getUser()->email : '');
        $this->getView()->Meta()->prependTitle($title);
        $this->setLayout('login');
    }

    private function flashVerifyEmail(string $message, string $type): void
    {
        $this->flashRedirect(
            translator()->trans('hello-email.messages.' . $message),
            $this->verifyEmailUrl(),
            $type,
            $this->getName()
        );
    }

    /**
     * A user who is signed in can use the page too.
     */
    protected function checkIsAuthenticated()
    {
    }
}
