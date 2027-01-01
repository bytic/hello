<?php

namespace ByTIC\Hello\Modules\AbstractModule\Forms\Users;

/**
 * Trait LoginFormTrait
 * @package ByTIC\Hello\Modules\AbstractModule\Forms\Users
 */
trait LoginFormTrait
{
    public function init()
    {
        parent::init();

        $this->removeClass('form-horizontal');
        $this->addClass('box', 'user-login');

        $this->addInput('email', translator()->trans('email'), true)
            ->addPassword('password', translator()->trans('password'), true);
        $this->getElement('email')
            ->setAttrib('autocomplete', 'email')
            ->setAttrib('autocapitalize', 'off')
            ->setAttrib('spellcheck', 'false');
        $this->getElement('password')
            ->setAttrib('autocomplete', 'current-password');

        $this->addButton('save', translator()->trans('signin'));
        $this->getButton('save')->addClass('pull-right')->addClass('float-end');
    }

    public function processValidation()
    {
        parent::processValidation();

        $email = $this->getElement('email');
        if (!$email->isError()) {
            $value = $email->getValue();
            if (!valid_email($value)) {
                $email->addError($this->getModelMessage('email.bad'));
            }
        }

        $password = $this->getElement('password');
        if ($email->isError() || $password->isError()) {
            return;
        }
        $model = $this->getModel();
        $request = ['email' => $email->getValue(), 'password' => $password->getValue()];
        if (!$model->authenticate($request)) {
            $blocked = method_exists($model, 'isBlockedByEmailValidation') && $model->isBlockedByEmailValidation();
            $email->addError(
                $blocked
                    ? translator()->trans('hello-email.messages.needed')
                    : $this->getModelMessage('login.error')
            );
            return;
        }
    }

    public function process()
    {
        return true;
    }

    /**
     * @inheritdoc
     */
    protected function getDataFromModel()
    {
        parent::getDataFromModel();
        $this->_addModelFormMessage('no-email', 'email.empty')
            ->_addModelFormMessage('no-password', 'password.empty');
    }
}
