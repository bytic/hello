<?php

declare(strict_types=1);

namespace ByTIC\Hello\Modules\Frontend\Forms\Users;

use ByTIC\Hello\Modules\AbstractModule\Forms\Users\ResetPasswordFormTrait;
use Nip\Form\FormModel;

/**
 * For an application without a form of its own.
 */
class ResetPasswordForm extends FormModel
{
    use ResetPasswordFormTrait {
        init as initResetPassword;
    }

    public function init()
    {
        $this->setRendererType('bootstrap5');
        $this->initResetPassword();
    }
}
