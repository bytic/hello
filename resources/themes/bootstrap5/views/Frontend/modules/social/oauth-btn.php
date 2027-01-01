<?php declare(strict_types=1);

use ByTIC\Hello\Connect\Display;

// Google and Facebook do not open in an iframe, so the modal opens them in a window
$inModal = $this->connectDisplay === Display::MODAL;
$providers = [
    'facebook' => 'facebook',
    'google' => 'google',
//    'twitter' => 'twitter',
];
?>

<div class="social-auth-btn row">
    <?php foreach ($providers as $provider => $icon) { ?>
        <?php $params = array_merge($this->authenticationVariables, ['provider' => $provider]); ?>
        <?php $params = $inModal ? array_merge($params, [Display::PARAM => Display::POPUP]) : $params; ?>
        <div class="col-sm-6">
            <a href="<?= $this->Url()->assemble('frontend.o_auth.with', $params); ?>"
               class="btn btn-sm btn-block btn-social btn-<?= $provider; ?>"
                <?= $inModal ? 'target="hello-connect" data-hello-popup' : ''; ?>>
                <i class="fa fa-<?= $icon; ?>"></i>
                <?= \Nip\Records\Locator\ModelLocator::get('users')->getLabel('auth.social'); ?>
                <strong><?= strtoupper($provider); ?></strong>
            </a>
        </div>
    <?php } ?>
</div>
