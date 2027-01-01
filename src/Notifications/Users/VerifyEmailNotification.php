<?php

declare(strict_types=1);

namespace ByTIC\Hello\Notifications\Users;

use ByTIC\NotifierBuilder\Notifications\TemplateNotification;

/**
 * Sends a link to confirm the e-mail address. The text is the template of its topic in the database.
 */
class VerifyEmailNotification extends TemplateNotification
{
}
