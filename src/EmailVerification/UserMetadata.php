<?php

declare(strict_types=1);

namespace ByTIC\Hello\EmailVerification;

/**
 * Reads and saves the values in the column "metadata", also when the application has a cast of its own for it, such as
 * "array" or "json".
 *
 * @internal
 */
final class UserMetadata
{
    public static function read($user, string $key)
    {
        return self::values($user->metadata)[$key] ?? null;
    }

    public static function write($user, string $key, $value): void
    {
        $metadata = $user->metadata;
        if ($metadata instanceof \ArrayAccess) {
            $metadata[$key] = $value;
            $user->metadata = $metadata;

            return;
        }
        // The casts "array", "json" and "object" read JSON, but do not write it
        $user->metadata = json_encode([$key => $value] + self::values($metadata), JSON_THROW_ON_ERROR);
    }

    /**
     * Saves only this column, in one step, and only if the column and the address are still those that were loaded.
     */
    public static function saveIfUnchanged($user): bool
    {
        $column = MetadataColumn::COLUMN;
        $loaded = $user->getOriginalData()[$column] ?? null;
        $new = $user->getDirty([$column])[$column] ?? null;
        if (null === $new) {
            return false;
        }

        $manager = $user->getManager();
        $query = $manager->newUpdateQuery();
        $query->data([$column => $new]);
        $query->where('`id` = ?', $user->id);
        $query->where("COALESCE(`email`, '') = ?", (string) $user->email);
        // As text, because MySQL does not compare JSON with a string
        $query->where("COALESCE(CAST(`$column` AS CHAR), '') = ?", (string) $loaded);
        $query->execute();
        $saved = 1 === (int) $manager->getDB()->getAdapter()->affectedRows();

        if ($saved) {
            $user->fillOriginal([$column => $new]);
        } else {
            // So that a later update() does not save it
            $user->metadata = $loaded;
        }

        return $saved;
    }

    private static function values($metadata): array
    {
        if (is_string($metadata) && '' !== $metadata) {
            $metadata = json_decode($metadata, true);
            if (!is_array($metadata)) {
                // Saving would lose what is there
                throw new \LogicException('The column "metadata" of the user is not JSON.');
            }
        }
        if ($metadata instanceof \ArrayObject) {
            return $metadata->getArrayCopy();
        }
        if ($metadata instanceof \Traversable) {
            return iterator_to_array($metadata);
        }

        return is_object($metadata) ? get_object_vars($metadata) : (array) $metadata;
    }
}
