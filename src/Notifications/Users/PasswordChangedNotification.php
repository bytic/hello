<?php

declare(strict_types=1);

namespace ByTIC\Hello\Notifications\Users;

use ByTIC\NotifierBuilder\Notifications\TemplateNotification;

/**
 * Tells a user that the password was changed. The text is the template of its topic in the database.
 */
class PasswordChangedNotification extends TemplateNotification
{
}
