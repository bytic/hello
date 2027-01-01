<?php

declare(strict_types=1);

namespace ByTIC\Hello\Notifications\Users;

/**
 * Sends the link to a user from before the verification, with the last day to confirm. See "grace" in config/hello.php.
 */
class VerifyExistingEmailNotification extends VerifyEmailNotification
{
}
