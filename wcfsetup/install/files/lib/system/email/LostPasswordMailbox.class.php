<?php

namespace wcf\system\email;

use wcf\data\user\User;

/**
 * Mailbox of a user that provides the key to reset the password. The database only contains
 * a hash of the key, but the templates and phrases expect it to be a property of the user.
 *
 * @since 6.2
 */
final class LostPasswordMailbox extends UserMailbox
{
    public function __construct(
        User $user,
        #[\SensitiveParameter]
        private readonly string $lostPasswordKey
    ) {
        parent::__construct($user);
    }

    #[\Override]
    public function getUser(): User
    {
        return new User(null, \array_merge(
            parent::getUser()->getData(),
            ['lostPasswordKey' => $this->lostPasswordKey]
        ));
    }
}
