<?php

namespace wcf\system\template\plugin;

use wcf\system\template\TemplateScriptingCompiler;
use wcf\system\WCF;

/**
 * Template prefilter plugin which compiles static language variables.
 *
 * Dynamic language variables will catched by the 'lang' compiler function.
 * It is recommended to use static language variables.
 *
 * Usage:
 *  {lang}wcf.foo{/lang}
 *  {lang}app.foo.bar{/lang}
 *
 * @author  Marcel Werk
 * @copyright   2001-2019 WoltLab GmbH
 * @license GNU Lesser General Public License <http://opensource.org/licenses/lgpl-license.php>
 */
class LangPrefilterTemplatePlugin implements IPrefilterTemplatePlugin
{
    /**
     * @inheritDoc
     */
    public function execute($templateName, $sourceContent, TemplateScriptingCompiler $compiler)
    {
        $ldq = \preg_quote($compiler->getLeftDelimiter(), '~');
        $rdq = \preg_quote($compiler->getRightDelimiter(), '~');

        return \preg_replace_callback(
            "~{$ldq}lang{$rdq}([\\w\\.]+){$ldq}/lang{$rdq}~",
            static function ($match) use ($compiler) {
                $value = WCF::getLanguage()->get($match[1]);

                // The value becomes a part of the template and is compiled with it. This must
                // not happen for phrases that are not eligible for template scripting.
                if (
                    \str_contains($value, $compiler->getLeftDelimiter())
                    && !\str_starts_with($match[1], 'wcf.global.')
                    && !WCF::getLanguage()->isDynamicItem($match[1])
                ) {
                    return \str_replace(
                        $compiler->getLeftDelimiter() . 'lang' . $compiler->getRightDelimiter(),
                        $compiler->getLeftDelimiter() . 'lang __literal=true' . $compiler->getRightDelimiter(),
                        $match[0]
                    );
                }

                return $value;
            },
            $sourceContent
        );
    }
}
