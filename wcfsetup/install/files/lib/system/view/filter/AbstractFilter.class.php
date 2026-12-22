<?php

namespace wcf\system\view\filter;

use wcf\data\DatabaseObject;
use wcf\data\DatabaseObjectList;
use wcf\system\WCF;
use wcf\util\StringUtil;

/**
 * Abstract implementation for view filters.
 *
 * @author      Marcel Werk
 * @copyright   2001-2025 WoltLab GmbH
 * @license     GNU Lesser General Public License <http://opensource.org/licenses/lgpl-license.php>
 * @since       6.2
 */
abstract class AbstractFilter implements IViewFilter
{
    public function __construct(
        protected readonly string $id,
        protected readonly string $languageItem,
        protected readonly string $databaseColumn = ''
    ) {}

    #[\Override]
    public function renderValue(string $value): string
    {
        return $value;
    }

    #[\Override]
    public function getId(): string
    {
        return $this->id;
    }

    #[\Override]
    public function getLabel(): string
    {
        return WCF::getLanguage()->get($this->languageItem);
    }

    /**
     * Encodes the plain text labels of the options, because the form fields output string labels as
     * HTML. Names of phrases are left untouched if they are going to be resolved by the form field
     * and the labels derived from objects are already encoded by it.
     *
     * @param array<string|int, mixed> $options
     * @return array<string|int, mixed>
     */
    protected function encodeLabels(array $options, bool $labelLanguageItems): array
    {
        return \array_map(static function (mixed $label) use ($labelLanguageItems): mixed {
            if (!\is_string($label)) {
                return $label;
            }

            if ($labelLanguageItems && \preg_match('~^([a-zA-Z0-9-_]+\.){2,}[a-zA-Z0-9-_]+$~', $label)) {
                return $label;
            }

            return StringUtil::encodeHTML($label);
        }, $options);
    }

    /**
     * @param DatabaseObjectList<DatabaseObject> $list
     */
    protected function getDatabaseColumnName(DatabaseObjectList $list): string
    {
        return ($this->databaseColumn ?: $list->getDatabaseTableAlias() . '.' . $this->id);
    }

    #[\Override]
    public function serializeValue(mixed $value): string
    {
        return (string)$value;
    }

    #[\Override]
    public function unserializeValue(string $value): mixed
    {
        return $value;
    }

    #[\Override]
    public function getFormDataId(): string
    {
        return $this->getId();
    }
}
