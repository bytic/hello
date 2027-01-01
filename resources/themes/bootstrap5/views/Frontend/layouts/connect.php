<?php

declare(strict_types=1);

/** The pages opened by sdk.js in another application: without the header and the footer of the site */
?>
<!DOCTYPE html>
<html lang="<?= translator()->getLocale(); ?>">
<?= $this->load('/modules/head'); ?>
<body class="hello-connect page-<?= $this->controller; ?>-<?= $this->action; ?>">
<style>
    /* The html element and the height of the body must not fill the iframe, because the iframe takes their height */
    html, body.hello-connect { min-height: 0; height: auto; background: transparent; }
    body.hello-connect .card { border: 0; box-shadow: none !important; background: transparent; }
    /* The debug bar of the test servers covers a page this small */
    .phpdebugbar { display: none !important; }
    .hello-connect-title { padding: 24px 56px 0; }
</style>
<div id="hello-connect-content">
    <?php if ($this->headerTitle) { ?>
        <h1 class="hello-connect-title h5 fw-semibold text-center mb-0"><?= $this->headerTitle; ?></h1>
    <?php } ?>
    <?= $this->render('content'); ?>
</div>
<?= $this->load('/connect/modules/scripts'); ?>
<?= $this->load('/modules/footer-body'); ?>
</body>
</html>
