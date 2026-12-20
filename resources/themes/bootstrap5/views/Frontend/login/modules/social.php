<h2 class="small text-secondary d-flex align-items-center gap-3 mt-5 mb-4">
    <span class="border-top flex-grow-1"></span>
    <?= \Nip\Records\Locator\ModelLocator::get('users')->getLabel('login.social'); ?>
    <span class="border-top flex-grow-1"></span>
</h2>

<?= $this->load('/modules/social/oauth-btn'); ?>
