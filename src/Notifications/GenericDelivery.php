<?php

declare(strict_types=1);

namespace ByTIC\Hello\Notifications;

use ByTIC\Notifications\ChannelManager;
use ByTIC\Notifications\Dispatcher\Dispatcher;
use ByTIC\NotifierBuilder\Notifications\NotificationFactory;
use ByTIC\NotifierBuilder\Notifications\TemplateNotification;
use ByTIC\NotifierBuilder\Recipients\Actions\GenerateNotifiables;
use ByTIC\NotifierBuilder\Templates\Models\Template;
use ByTIC\NotifierBuilder\Utility\NotifierBuilderModels;
use ByTIC\NotifierBuilder\Utility\PackageConfig;

/**
 * Sends the e-mails with the texts of the translations, for an application without the tables of notifier-builder.
 *
 * @internal
 */
final class GenericDelivery
{
    public static function isNeeded(): bool
    {
        $managers = [
            NotifierBuilderModels::topics(),
            NotifierBuilderModels::recipients(),
            NotifierBuilderModels::templates(),
        ];
        // Not describeTable(), which ends the process or keeps the answer in a cache
        $tables = array_change_key_case($managers[0]->getDB()->getAdapter()->getTables());
        foreach ($managers as $manager) {
            if (!isset($tables[strtolower($manager->getTable())])) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return int How many were sent
     */
    public static function send($user, string $trigger): int
    {
        $options = PackageConfig::topics()['users'][$trigger]['user'] ?? null;
        if (null === $options || !($options['active'] ?? true)) {
            return 0;
        }

        $class = NotificationFactory::classFor('users', $trigger, 'user');
        $notification = new $class();
        $notification->setSubjectRecord($user);
        $notification->setNotificationMessage(self::template($trigger, $options));
        // A class of the application may need the record itself
        $notifiable = $notification instanceof TemplateNotification ? GenerateNotifiables::routable($user) : $user;
        $channels = $notification->via($notifiable) ?: [];
        if ([] !== $channels) {
            (new Dispatcher(ChannelManager::instance()))->sendNow([$notifiable], $notification, $channels);
        }

        return count($channels);
    }

    /**
     * Nothing is stored here, so the text can be in the language of the visitor, unless the application wrote its own.
     */
    private static function template(string $trigger, array $options): Template
    {
        $first = UserNotifications::topics()['users'][$trigger]['user'];
        $own = $options['templates']['email'] ?? $options;
        $text = NotificationTexts::get($trigger);

        $template = new Template();
        foreach (['subject', 'content'] as $part) {
            $template->{$part} = isset($own[$part]) && $own[$part] !== $first[$part] ? $own[$part] : $text[$part];
        }

        return $template;
    }
}
