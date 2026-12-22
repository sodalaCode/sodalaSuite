<?php

namespace wcf\acp\form;

use wcf\data\object\type\ObjectType;
use wcf\system\WCF;

/**
 * Shows the user bulk processing form.
 *
 * @author  Matthias Schmidt
 * @copyright   2001-2019 WoltLab GmbH
 * @license GNU Lesser General Public License <http://opensource.org/licenses/lgpl-license.php>
 */
class UserBulkProcessingForm extends AbstractBulkProcessingForm
{
    /**
     * @inheritDoc
     */
    public $activeMenuItem = 'wcf.acp.menu.link.user.bulkProcessing';

    /**
     * @inheritDoc
     */
    public $objectTypeName = 'com.woltlab.wcf.bulkProcessing.user';

    #[\Override]
    protected function canUseCondition(ObjectType $objectType): bool
    {
        // The number of matches discloses the email addresses, because any part of them can be searched for.
        return $objectType->objectType !== 'com.woltlab.wcf.email'
            || WCF::getSession()->getPermission('admin.user.canEditMailAddress');
    }
}
