<?php

declare(strict_types=1);

namespace ByTIC\Hello\Models\Users\Traits;

use ByTIC\DataObjects\Casts\Metadata\AsMetadataObject;
use ByTIC\Hello\Models\Users\UserMetadata;

/**
 * Values of the user that need no column of their own, in the JSON column "metadata":
 *
 *     $user->metadata->set('newsletter', true);
 *     $user->update();
 *
 * @property UserMetadata $metadata
 */
trait HasMetadata
{
    /**
     * A cast of the application for this column stays.
     */
    public function bootHasMetadata()
    {
        if (!$this->hasCast('metadata')) {
            $this->addCast('metadata', AsMetadataObject::class . ':json,' . UserMetadata::class);
        }
    }
}
