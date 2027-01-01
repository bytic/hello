<?php

$escape = static fn ($text) => htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
$label = static fn (string $name) => $escape(translator()->trans('hello-email.labels.' . $name));
// Where to go after the sign-in, and if this is in a popup
$action = fn (array $params = []) => $escape(
    '?' . http_build_query($params + array_filter((array) $this->authenticationVariables))
);
?>
<div class="card card-default">
    <div class="card-body">
        <?= $this->Flash()->render($this->controller); ?>

        <?php if ($this->verifyEmailUser) { ?>
            <form method="post" action="<?= $action(['token' => $this->verifyEmailToken]); ?>">
                <p><?= $label('confirm_text'); ?> <strong><?= $escape($this->verifyEmailUser->email); ?></strong></p>
                <button type="submit" class="btn btn-primary"><?= $label('confirm'); ?></button>
            </form>
        <?php } else { ?>
            <form method="post" action="<?= $action(); ?>">
                <p><?= $label('resend_text'); ?></p>
                <div class="mb-3">
                    <label class="form-label" for="verify-email"><?= $label('email'); ?></label>
                    <input type="email" name="email" id="verify-email" class="form-control" autocomplete="email" required
                           value="<?= $escape($this->verifyEmailAddress); ?>">
                </div>
                <button type="submit" class="btn btn-primary"><?= $label('resend'); ?></button>
            </form>
            <p class="mt-4 mb-0">
                <?= $label('login_text'); ?>
                <a href="<?= $escape($this->Url()->assemble(
                    'frontend.login',
                    array_filter((array) $this->authenticationVariables)
                )); ?>"><?= $label('login'); ?></a>
            </p>
        <?php } ?>
    </div>
</div>
