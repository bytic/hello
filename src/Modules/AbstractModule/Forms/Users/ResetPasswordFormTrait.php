<?php

declare(strict_types=1);

namespace ByTIC\Hello\Modules\AbstractModule\Forms\Users;

use ByTIC\Hello\EmailVerification\EmailVerification;
use ByTIC\Hello\Notifications\UserNotifications;
use ByTIC\Hello\Passwords\ResetToken;

/**
 * The form behind the link of the e-mail. The link proves who the user is, so there is no old password.
 *
 * @method getModel
 */
trait ResetPasswordFormTrait
{
    private bool $linkAlreadyUsed = false;

    public function init()
    {
        parent::init();
        // The address has the token, and must never have the password
        $this->setMethod('post');
        $this->removeClass('form-horizontal');
        $this->addClass('user-recover');

        $this->addPassword('password_new', translator()->trans('hello-password.labels.new'), true);
        $this->addPassword('password_repeat', translator()->trans('hello-password.labels.repeat'), true);
        foreach (['password_new', 'password_repeat'] as $name) {
            $this->getElement($name)->setAttrib('autocomplete', 'new-password');
        }

        $this->addButton('save', translator()->trans('hello-password.labels.submit'));
    }

    public function processValidation()
    {
        parent::processValidation();

        $password = $this->getElement('password_new');
        $repeat = $this->getElement('password_repeat');
        if (
            !$password->isError()
            && !$repeat->isError()
            && (string) $password->getValue() !== (string) $repeat->getValue()
        ) {
            $password->addError(translator()->trans('hello-password.messages.match'));
        }
    }

    public function processRequest()
    {
        return parent::processRequest() && !$this->linkAlreadyUsed;
    }

    public function process()
    {
        $user = $this->getModel();
        $passwordOfTheLink = (string) $user->password;
        $user->new_password = $this->getElement('password_new')->getValue();
        $user->hashPassword();
        if (!ResetToken::replacePassword($user, $passwordOfTheLink)) {
            $this->linkAlreadyUsed = true;
            $this->addError(translator()->trans('hello-password.messages.invalid'));

            return false;
        }
        // The link came by e-mail, so the address is right, unless it was changed in this moment
        if (!$user->hasValidatedEmail() || EmailVerification::startsGraceFor($user)) {
            EmailVerification::confirm($user);
        }
        $user->update();
        UserNotifications::notify($user, UserNotifications::PASSWORD_CHANGED);

        return true;
    }

    protected function getDataFromModel()
    {
        parent::getDataFromModel();
        $message = translator()->trans('hello-password.messages.empty');
        $this->_messageTemplates['no-password_new'] = $message;
        $this->_messageTemplates['no-password_repeat'] = $message;
    }
}
