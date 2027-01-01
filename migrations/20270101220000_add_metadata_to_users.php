<?php

declare(strict_types=1);

use ByTIC\Hello\EmailVerification\MetadataColumn;
use Phinx\Migration\AbstractMigration;

/**
 * The column "metadata" of the users, for the e-mail verification. One that is there already stays as it is.
 */
final class AddMetadataToUsers extends AbstractMigration
{
    public function up(): void
    {
        $this->getOutput()->writeln(' ' . MetadataColumn::create());
    }

    /**
     * The column stays, because the application may keep its own values there.
     */
    public function down(): void
    {
    }
}
