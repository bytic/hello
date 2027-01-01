<?php

declare(strict_types=1);

namespace ByTIC\Hello\EmailVerification;

use ByTIC\Hello\Utility\ModelsHelper;

/**
 * Adds the column of the trait HasMetadata to the table of the users, wherever their repository says that it is.
 */
final class MetadataColumn
{
    public const COLUMN = 'metadata';

    /** Who is in the table before the verification is on does not have to confirm anything */
    private const FIRST_VALUE = '{"emailValidated":true,"emailValidationCode":null}';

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

        $version = (string) current((array) $connection->execute('SELECT VERSION() AS version')->fetchResult());
        // An older server has no default for JSON. There the column is empty, which counts as validated too.
        $default = self::hasJsonDefault($version) ? " DEFAULT ('" . self::FIRST_VALUE . "')" : '';
        $connection->execute('ALTER TABLE ' . $table . ' ADD COLUMN ' . $column . ' JSON NULL' . $default);

        return 'The table ' . $table . ' has the new column ' . $column . '.';
    }

    public static function hasJsonDefault(string $version): bool
    {
        // Such as "8.0.36", "11.4.2-MariaDB" or "5.5.5-10.6.12-MariaDB"
        if (false !== stripos($version, 'mariadb')) {
            preg_match('/(\d+\.\d+\.\d+)-mariadb/i', $version, $found);

            return version_compare($found[1] ?? '0', '10.2.7', '>=');
        }

        return version_compare((string) preg_replace('/[^\d.].*$/', '', $version), '8.0.13', '>=');
    }

    private static function quote(string $name): string
    {
        return '`' . str_replace('`', '``', $name) . '`';
    }
}
