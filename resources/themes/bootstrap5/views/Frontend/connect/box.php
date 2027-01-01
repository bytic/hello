<?php

declare(strict_types=1);

use Nip\Records\Locator\ModelLocator;
use Nip\Utility\EncodedHtmlString;

/** The border and the background are on the element of the application, in sdk.js */
$users = ModelLocator::get('users');
$close = EncodedHtmlString::encode(translator()->trans('hello-connect.labels.close'));
$user = $this->connectUser;
?>
<div class="d-flex flex-wrap align-items-center justify-content-between gap-3"<?= $user ? ' data-hello-user' : ''; ?>>
    <?php if ($user) { ?>
        <div class="text-break">
            <?= translator()->trans('hello-connect.labels.logged-in'); ?>
            <strong><?= EncodedHtmlString::encode($user->getName()); ?></strong>
            <div class="small text-secondary"><?= EncodedHtmlString::encode($user->email); ?></div>
            <?= $this->load('/verify_email/modules/deadline', ['verifyEmailUser' => $user]); ?>
        </div>
        <a href="<?= $this->Url()->assemble('frontend.logout', $this->connectVariables); ?>"
           class="btn btn-sm btn-outline-secondary">
            <?= $users->getLabel('logout'); ?>
        </a>
    <?php } else { ?>
        <?php if ($this->connectMessage) { ?>
            <div style="flex: 1 1 260px"><?= $this->connectMessage; ?></div>
        <?php } ?>
        <div class="d-flex flex-wrap gap-2">
            <?php if ($this->connectEmbedded) { ?>
                <button type="button" class="btn btn-primary" data-hello-window>
                    <?= translator()->trans('hello-connect.labels.open-window'); ?>
                </button>
            <?php } else { ?>
                <?php foreach (['login' => 'btn-primary', 'register' => 'btn-outline-primary'] as $mode => $class) { ?>
                    <button type="button" class="btn <?= $class; ?>" data-hello-open="<?= $mode; ?>"
                            data-title="<?= EncodedHtmlString::encode($users->getLabel($mode . '-title')); ?>"
                            data-close="<?= $close; ?>">
                        <?= $users->getLabel($mode); ?>
                    </button>
                <?php } ?>
            <?php } ?>
        </div>
    <?php } ?>
</div>
