<?php

namespace wcf\form;

use wcf\data\user\User;
use wcf\system\exception\NamedUserException;
use wcf\system\flood\FloodControl;
use wcf\system\WCF;
use wcf\util\HtmlString;

/**
 * Limits the number of activation mails that can be requested by a user. These mails are sent
 * to an address that is chosen by the user and has not been verified yet. The limit is shared
 * with the form for lost passwords, because it protects the same mailboxes.
 *
 * @since 6.2
 */
trait TActivationMailFloodControl
{
    /**
     * @throws NamedUserException if the user requested too many mails
     */
    private function assertCanSendActivationMail(User $user): void
    {
        $requests = FloodControl::getInstance()->countUserContent(
            'com.woltlab.wcf.lostPasswordForm',
            $user->userID,
            new \DateInterval('PT24H')
        );
        if ($requests['count'] >= 5) {
            throw new NamedUserException(HtmlString::fromSafeHtml(
                WCF::getLanguage()->getDynamicVariable('wcf.page.error.flood')
            ));
        }
    }

    private function registerActivationMail(User $user): void
    {
        FloodControl::getInstance()->registerUserContent('com.woltlab.wcf.lostPasswordForm', $user->userID);
    }
}
