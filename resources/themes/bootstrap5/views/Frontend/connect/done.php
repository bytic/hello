<?php

declare(strict_types=1);

$event = $this->_user->authenticated() ? 'login' : 'logout';
?>
<p class="p-4 mb-0 text-center"><?= translator()->trans('hello-connect.messages.' . $event); ?></p>
<script>
    window.addEventListener('load', function () {
        window.helloConnect.done(<?= json_encode($event); ?>);
    });
</script>
