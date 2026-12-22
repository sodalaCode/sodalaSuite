<?php

namespace wcf\system\html;

/**
 * Removes scripts from short HTML snippets, for example the description of a trophy or the
 * caption of an image.
 *
 * These snippets are written by users that are permitted to manage a single type of content.
 * This does not include the permission to execute scripts on behalf of every visitor.
 *
 * @since 6.2
 */
final class HtmlDescriptionFilter
{
    private static \HTMLPurifier $purifier;

    /**
     * @var array<string, string>
     */
    private static array $cache = [];

    public static function filter(string $html): string
    {
        // There is nothing to filter without any tags or entities.
        if (\strpbrk($html, '<>&') === false) {
            return $html;
        }

        return self::$cache[$html] ??= self::getPurifier()->purify($html);
    }

    private static function getPurifier(): \HTMLPurifier
    {
        if (isset(self::$purifier)) {
            return self::$purifier;
        }

        $config = \HTMLPurifier_Config::createDefault();
        $config->autoFinalize = false;
        $config->set('Attr.AllowedFrameTargets', ['_blank']);
        $config->set('Cache.DefinitionImpl', null);

        $definition = $config->getHTMLDefinition(true);
        $definition->addElement('figure', 'Block', 'Flow', 'Common');
        $definition->addElement('figcaption', 'Block', 'Flow', 'Common');
        $definition->addElement('mark', 'Inline', 'Inline', 'Common');
        $definition->addElement('section', 'Block', 'Flow', 'Common');
        $definition->addElement('fa-icon', 'Inline', 'Empty', '', [
            'name' => 'Text',
            'size' => 'Number',
            'solid' => 'Bool',
        ]);

        $config->autoFinalize = true;
        $config->finalize();

        return self::$purifier = new \HTMLPurifier($config);
    }
}
