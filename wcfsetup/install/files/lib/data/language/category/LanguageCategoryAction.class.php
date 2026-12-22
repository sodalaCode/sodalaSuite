<?php

namespace wcf\data\language\category;

use wcf\data\AbstractDatabaseObjectAction;
use wcf\data\language\Language;
use wcf\system\exception\UserInputException;

/**
 * Executes language category-related actions.
 *
 * @author  Alexander Ebert
 * @copyright   2001-2019 WoltLab GmbH
 * @license GNU Lesser General Public License <http://opensource.org/licenses/lgpl-license.php>
 *
 * @extends AbstractDatabaseObjectAction<LanguageCategory, LanguageCategoryEditor>
 */
class LanguageCategoryAction extends AbstractDatabaseObjectAction
{
    /**
     * @inheritDoc
     */
    protected $className = LanguageCategoryEditor::class;

    /**
     * @inheritDoc
     */
    protected $permissionsCreate = ['admin.language.canManageLanguage'];

    /**
     * @inheritDoc
     */
    protected $permissionsDelete = ['admin.language.canManageLanguage'];

    /**
     * @inheritDoc
     */
    protected $permissionsUpdate = ['admin.language.canManageLanguage'];

    /**
     * @inheritDoc
     */
    protected $requireACP = ['create', 'delete', 'update'];

    #[\Override]
    public function validateCreate()
    {
        parent::validateCreate();

        $this->readString('languageCategory', false, 'data');
        $this->validateCategoryName();
    }

    #[\Override]
    public function validateUpdate()
    {
        parent::validateUpdate();

        if (isset($this->parameters['data']['languageCategory'])) {
            $this->validateCategoryName();
        }
    }

    /**
     * The name is used to generate the filenames of the compiled phrases.
     */
    private function validateCategoryName(): void
    {
        $categoryName = $this->parameters['data']['languageCategory'];

        if (!\is_string($categoryName) || !\preg_match(Language::CATEGORY_PATTERN, $categoryName)) {
            throw new UserInputException('languageCategory', 'invalid');
        }
    }
}
