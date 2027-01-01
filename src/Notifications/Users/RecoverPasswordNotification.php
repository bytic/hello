<?php

declare(strict_types=1);

namespace ByTIC\Hello\Notifications\Users;

use ByTIC\NotifierBuilder\Notifications\TemplateNotification;

/**
 * Sends a new password to a user who forgot it. The text is the template of its topic in the database.
 */
class RecoverPasswordNotification extends TemplateNotification
{
}
