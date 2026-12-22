<?php

namespace wcf\form;

use wcf\data\user\authentication\failure\UserAuthenticationFailure;
use wcf\data\user\authentication\failure\UserAuthenticationFailureAction;
use wcf\data\user\User;
use wcf\system\exception\NamedUserException;
use wcf\system\WCF;
use wcf\util\HtmlString;
use wcf\util\UserUtil;

/**
 * Protects forms that verify the password of an arbitrary account without performing
 * a login against brute force attacks, using the limits of the login form.
 *
 * @since 6.2
 */
trait TUserAuthenticationFailureForm
{
    /**
     * @throws NamedUserException if the client exceeded the number of failed attempts
     */
    private function assertClientIsNotBlocked(): void
    {
        if (!ENABLE_USER_AUTHENTICATION_FAILURE || !USER_AUTHENTICATION_FAILURE_IP_BLOCK) {
            return;
        }

        $failures = UserAuthenticationFailure::countIPFailures(UserUtil::getIpAddress());
        if ($failures >= USER_AUTHENTICATION_FAILURE_IP_BLOCK) {
            throw new NamedUserException(HtmlString::fromSafeHtml(
                WCF::getLanguage()->getDynamicVariable('wcf.user.login.blocked')
            ));
        }
    }

    private function saveAuthenticationFailure(User $user): void
    {
        if (!ENABLE_USER_AUTHENTICATION_FAILURE) {
            return;
        }

        (new UserAuthenticationFailureAction([], 'create', [
            'data' => [
                'environment' => 'user',
                'userID' => $user->userID,
                'username' => \mb_substr($user->username, 0, 100),
                'time' => TIME_NOW,
                'ipAddress' => UserUtil::getIpAddress(),
                'userAgent' => UserUtil::getUserAgent(),
                'validationError' => 'invalidPassword',
            ],
        ]))->executeAction();
    }
}
