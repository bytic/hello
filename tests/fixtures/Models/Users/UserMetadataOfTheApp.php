<?php

declare(strict_types=1);

namespace ByTIC\Hello\Tests\Fixtures\Models\Users;

use ByTIC\Hello\Models\Users\UserMetadata;

class UserMetadataOfTheApp extends UserMetadata
{
    public function wantsNewsletter(): bool
    {
        return true === $this->get('newsletter');
    }
}
