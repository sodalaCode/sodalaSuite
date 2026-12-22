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
     * @param DatabaseObjectList<DatabaseObject> $list
     */
    protected function getDatabaseColumnName(DatabaseObjectList $list): string
    {
        return ($this->databaseColumn ?: $list->getDatabaseTableAlias() . '.' . $this->id);
    }

    /**
     * Encodes labels for the use in a selection form field which outputs plain strings
     * as HTML. The labels of objects are encoded by the form field itself and language
     * items are not affected by the encoding.
     *
     * @param array<string|int, mixed> $options
     * @return array<string|int, mixed>
     * @since 6.2
     */
    protected function encodeOptionLabels(array $options): array
    {
        return \array_map(
            static fn(mixed $label) => \is_string($label) ? StringUtil::encodeHTML($label) : $label,
            $options
        );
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
