<?php

declare(strict_types=1);

namespace ByTIC\Hello\EmailVerification;

use ByTIC\Hello\Utility\ModelsHelper;

/**
 * Adds the column of the trait HasMetadata to the table of the users, wherever their repository says that it is.
 * It is empty at first, and a user without values has nothing to confirm.
 */
final class MetadataColumn
{
    public const COLUMN = 'metadata';

    /**
     * An application whose own migration creates the users later can call this at the end of it.
     *
     * @return string What was done
     */
    public static function create(): string
    {
        $users = ModelsHelper::users();
        $connection = $users->getDB();
        $name = $users->getTable();
        $database = (string) $connection->getDatabase();
        $table = ('' !== $database ? self::quote($database) . '.' : '') . self::quote($name);

        if (!isset(array_change_key_case($connection->getAdapter()->getTables())[strtolower($name)])) {
            return 'There is no table ' . $table . ', so it gets no column for the e-mail verification. Call '
                . self::class . '::create() in the migration that creates it.';
        }
        $column = self::quote(self::COLUMN);
        $found = $connection->execute('SHOW COLUMNS FROM ' . $table . " LIKE '" . self::COLUMN . "'");
        if ($found->fetchResult()) {
            return 'The table ' . $table . ' has the column ' . $column . ' already.';
        }

        $connection->execute('ALTER TABLE ' . $table . ' ADD COLUMN ' . $column . ' JSON NULL');

        return 'The table ' . $table . ' has the new column ' . $column . '.';
    }

    private static function quote(string $name): string
    {
        return '`' . str_replace('`', '``', $name) . '`';
    }
}
