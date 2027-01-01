<?php

declare(strict_types=1);

namespace ByTIC\Hello\Notifications\Users;

use ByTIC\NotifierBuilder\Notifications\TemplateNotification;

/**
 * Sends a link to choose a new password. The text is the template of its topic in the database.
 */
class ResetPasswordNotification extends TemplateNotification
{
}
