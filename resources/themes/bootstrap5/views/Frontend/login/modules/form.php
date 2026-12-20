<?php declare(strict_types=1);
/** @var Frontend_Forms_User_Login $form */
$form = $this->forms['login'];
$renderer = $form->getRenderer();
$showPasswordLabel = translator()->trans('show');
$hidePasswordLabel = translator()->trans('hide');
?>
<?= $renderer->openTag(); ?>
<?= $renderer->renderHidden(); ?>
<?= $renderer->renderRow($form->getElement('email')); ?>
<?php $passwordElement = $form->getElement('password'); ?>
<div class="row-password mt-4">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-1">
        <?= $renderer->renderLabel($passwordElement); ?>
        <a href="<?= $this->Url()->assemble('frontend.recover', $this->authenticationVariables); ?>" class="small">
            <?= \Nip\Records\Locator\ModelLocator::get('users')->getLabel('recoverPassword.question'); ?>
        </a>
    </div>
    <div class="input-group login-password-field">
        <?= $renderer->renderElement($passwordElement); ?>
        <button
                type="button"
                class="btn btn-outline-secondary shadow-none fs-6"
                data-password-toggle="true"
                aria-label="<?= $showPasswordLabel; ?>"
                aria-pressed="false">
            <span class="show-label"><?= $showPasswordLabel; ?></span>
            <span class="hide-label d-none"><?= $hidePasswordLabel; ?></span>
        </button>
    </div>
</div>
<div class="d-grid gap-4 mt-5 text-center">
    <?php foreach ($form->getButtons() as $button) { ?>
        <?= $button->render(); ?>
    <?php } ?>
    <a class="small" href="<?= $this->Url()->assemble('frontend.register', $this->authenticationVariables); ?>">
        <?= \Nip\Records\Locator\ModelLocator::get('users')->getLabel('register'); ?>
    </a>
</div>
<?= $renderer->closeTag(); ?>
