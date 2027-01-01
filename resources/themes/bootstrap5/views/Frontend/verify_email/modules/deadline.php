<?php

declare(strict_types=1);

use ByTIC\Hello\EmailVerification\EmailVerification;
use ByTIC\Hello\Utility\ConfigHelper;
use Nip\Utility\EncodedHtmlString;

/** For a user who is signed in and can still do so, until a date, without confirming the address */
$date = EmailVerification::pendingDeadline($verifyEmailUser ?? null);
if (null === $date) {
    return;
}
$url = $this->Url()->assemble(ConfigHelper::get('email_verification.route', 'frontend.verify_email'));
?>
<div class="small mt-2">
    <?= EncodedHtmlString::encode(translator()->trans('hello-email.messages.deadline', ['date' => $date])); ?>
    <a href="<?= EncodedHtmlString::encode($url); ?>" target="_blank">
        <?= EncodedHtmlString::encode(translator()->trans('hello-email.labels.resend')); ?>
    </a>
</div>
