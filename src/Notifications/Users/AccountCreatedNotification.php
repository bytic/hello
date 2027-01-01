<?php

declare(strict_types=1);

namespace ByTIC\Hello\Notifications\Users;

use ByTIC\NotifierBuilder\Notifications\TemplateNotification;

/**
 * Welcomes a user who made an account. The text is the template of its topic in the database.
 */
class AccountCreatedNotification extends TemplateNotification
{
}
