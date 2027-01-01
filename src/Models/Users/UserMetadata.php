<?php

declare(strict_types=1);

namespace ByTIC\Hello\Models\Users;

use ByTIC\DataObjects\Casts\Metadata\Metadata;

/**
 * The values in the JSON column "metadata" of a user, such as those of the e-mail verification.
 *
 * An application that extends it uses its own class in the cast:
 *
 *     $this->addCast('metadata', AsMetadataObject::class . ':json,' . MyUserMetadata::class);
 */
class UserMetadata extends Metadata
{
    /** False until the user confirms the address. Any other value, or none, is for who has nothing to confirm. */
    public const EMAIL_VALIDATED = 'emailValidated';

    /** When the last link expires and the hash of its code. Who reads the database cannot confirm. */
    public const EMAIL_VALIDATION_CODE = 'emailValidationCode';

    /** When a user from before the verification cannot sign in anymore without confirming. Only for these users. */
    public const EMAIL_VALIDATION_DEADLINE = 'emailValidationDeadline';

    /** When the last link was sent */
    public const EMAIL_VALIDATION_SENT_AT = 'emailValidationSentAt';

    /**
     * Also for a user whose application has another cast for the column, such as "array". A change here is also there.
     */
    public static function of($user): self
    {
        $metadata = $user->metadata;
        if ($metadata instanceof self) {
            return $metadata;
        }

        return (new self(self::values($metadata)))->setObserver(static function (self $changed) use ($user): void {
            $metadata = $user->metadata;
            if (!$metadata instanceof \ArrayAccess) {
                // The casts "array", "json" and "object" read JSON, but do not write it
                $user->metadata = json_encode($changed, JSON_THROW_ON_ERROR);

                return;
            }
            foreach ($changed as $key => $value) {
                $metadata[$key] = $value;
            }
            $user->metadata = $metadata;
        });
    }

    public function isEmailValidated(): bool
    {
        return false !== $this->get(self::EMAIL_VALIDATED);
    }

    public function setEmailValidated(bool $validated): self
    {
        return $this->set(self::EMAIL_VALIDATED, $validated);
    }

    public function getEmailValidationCode(): ?string
    {
        return $this->get(self::EMAIL_VALIDATION_CODE);
    }

    public function setEmailValidationCode(?string $code): self
    {
        return $this->set(self::EMAIL_VALIDATION_CODE, $code);
    }

    /**
     * Nobody asked this user yet, who is from before the verification.
     */
    public function isEmailUnknown(): bool
    {
        return null === $this->get(self::EMAIL_VALIDATED);
    }

    public function getEmailValidationDeadline(): ?int
    {
        $deadline = $this->get(self::EMAIL_VALIDATION_DEADLINE);

        return null === $deadline ? null : (int) $deadline;
    }

    public function setEmailValidationDeadline(?int $deadline): self
    {
        return $this->set(self::EMAIL_VALIDATION_DEADLINE, $deadline);
    }

    public function getEmailValidationSentAt(): ?int
    {
        $sentAt = $this->get(self::EMAIL_VALIDATION_SENT_AT);

        return null === $sentAt ? null : (int) $sentAt;
    }

    public function setEmailValidationSentAt(?int $sentAt): self
    {
        return $this->set(self::EMAIL_VALIDATION_SENT_AT, $sentAt);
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
        if ($metadata instanceof \Traversable) {
            return iterator_to_array($metadata);
        }

        return is_object($metadata) ? get_object_vars($metadata) : (array) $metadata;
    }
}
