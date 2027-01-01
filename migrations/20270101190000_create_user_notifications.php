<?php

declare(strict_types=1);

use ByTIC\Hello\Notifications\UserNotifications;
use Phinx\Migration\AbstractMigration;

/**
 * Puts the e-mails to users in the database, so that an admin can edit them before the first one is sent.
 *
 * An application that gets bytic/notifier-builder later runs the command notifier-builder:topics:sync.
 */
final class CreateUserNotifications extends AbstractMigration
{
    public function up(): void
    {
        if ($this->hasTable('notifications-topics')) {
            UserNotifications::createInDatabase();
        }
    }

    /**
     * The texts stay, because an admin may have changed them.
     */
    public function down(): void
    {
    }
}
