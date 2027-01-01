<?php

declare(strict_types=1);

namespace ByTIC\Hello\Notifications;

use ByTIC\Hello\Utility\PathHelper;
use Nip\Container\Container;

/**
 * The generic texts of the e-mails, in resources/lang. The application changes them in its own translations.
 *
 * @internal
 */
final class NotificationTexts
{
    /**
     * @param string|null $locale Null for the language of the visitor
     *
     * @return array{subject: string, content: string}
     */
    public static function get(string $trigger, ?string $locale = null): array
    {
        $translator = Container::getInstance()?->has('translator') ? Container::getInstance()->get('translator') : null;
        $locale ??= $translator?->getLocale() ?? 'en';
        $language = strtolower(substr($locale, 0, 2));
        $files = [self::file($language), self::file('en')];

        $texts = [];
        foreach (['subject', 'content'] as $part) {
            $key = 'hello-notifications.' . $trigger . '.' . $part;
            foreach ($translator ? [$locale, $language] : [] as $name) {
                if ($translator->getCatalogue($name)->defines($key)) {
                    $texts[$part] = $translator->trans($key, [], null, $name);
                    continue 2;
                }
            }
            // The application did not enable this language
            $texts[$part] = $files[0][$key] ?? $files[1][$key];
        }

        return $texts;
    }

    /**
     * @return array<string, string>
     */
    private static function file(string $language): array
    {
        $file = PathHelper::basePath('/resources/lang/' . basename($language) . '/hello-notifications.php');

        return is_file($file) ? require $file : [];
    }
}
