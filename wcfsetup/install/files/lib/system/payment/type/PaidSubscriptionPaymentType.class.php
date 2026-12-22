<?php

namespace wcf\system\payment\type;

use wcf\data\paid\subscription\PaidSubscription;
use wcf\data\paid\subscription\transaction\log\PaidSubscriptionTransactionLog;
use wcf\data\paid\subscription\transaction\log\PaidSubscriptionTransactionLogAction;
use wcf\data\paid\subscription\user\PaidSubscriptionUser;
use wcf\data\paid\subscription\user\PaidSubscriptionUserAction;
use wcf\data\user\User;
use wcf\system\exception\SystemException;
use wcf\system\WCF;

/**
 * IPaymentType implementation for paid subscriptions.
 *
 * @author  Marcel Werk
 * @copyright   2001-2019 WoltLab GmbH
 * @license GNU Lesser General Public License <http://opensource.org/licenses/lgpl-license.php>
 */
class PaidSubscriptionPaymentType extends AbstractPaymentType
{
    /**
     * @inheritDoc
     */
    public function processTransaction(
        $paymentMethodObjectTypeID,
        $token,
        $amount,
        $currency,
        $transactionID,
        $status,
        $transactionDetails
    ) {
        $userSubscription = $user = $subscription = null;
        try {
            $tokenParts = \explode(':', $token);
            if (\count($tokenParts) != 2) {
                throw new SystemException('invalid token');
            }
            [$userID, $subscriptionID] = $tokenParts;

            // get user object
            $user = new User(\intval($userID));
            if (!$user->userID) {
                throw new SystemException('invalid user');
            }

            // get subscription object
            $subscription = new PaidSubscription(\intval($subscriptionID));
            if (!$subscription->subscriptionID) {
                throw new SystemException('invalid subscription');
            }

            // search for existing subscription
            $userSubscription = PaidSubscriptionUser::getSubscriptionUser(
                $subscription->subscriptionID,
                $user->userID
            );

            // search log for transaction id
            $logEntry = PaidSubscriptionTransactionLog::getLogByTransactionID(
                $paymentMethodObjectTypeID,
                $transactionID
            );
            if ($logEntry !== null) {
                throw new SystemException('transaction already processed');
            }

            if ($status == 'reversed' || $status == 'canceled_reversal') {
                $this->validateParentTransaction(
                    $paymentMethodObjectTypeID,
                    $user,
                    $subscription,
                    $transactionDetails
                );
            }

            $logMessage = '';
            if ($status == 'completed') {
                // validate payment amount
                if ($amount != $subscription->cost || $currency != $subscription->currency) {
                    throw new SystemException('invalid payment amount');
                }

                // The token is controlled by the client, subscriptions that are no longer
                // offered can only be renewed by their existing subscribers.
                if ($subscription->isDisabled && $userSubscription === null) {
                    throw new SystemException('subscription is disabled');
                }

                // active/extend subscription
                if ($userSubscription === null) {
                    // create new subscription
                    $action = new PaidSubscriptionUserAction([], 'create', [
                        'user' => $user,
                        'subscription' => $subscription,
                    ]);
                    $returnValues = $action->executeAction();
                    $userSubscription = $returnValues['returnValues'];
                } else {
                    // extend existing subscription
                    $action = new PaidSubscriptionUserAction([$userSubscription], 'extend');
                    $action->executeAction();
                }
                $logMessage = 'payment completed';
            }
            if ($status == 'reversed') {
                if ($userSubscription !== null) {
                    // revoke subscription
                    $action = new PaidSubscriptionUserAction([$userSubscription], 'revoke');
                    $action->executeAction();
                }
                $logMessage = 'payment reversed';
            }
            if ($status == 'canceled_reversal') {
                if ($userSubscription !== null) {
                    // restore subscription
                    $action = new PaidSubscriptionUserAction([$userSubscription], 'restore');
                    $action->executeAction();
                }
                $logMessage = 'reversal canceled';
            }

            // log success
            $action = new PaidSubscriptionTransactionLogAction([], 'create', [
                'data' => [
                    'subscriptionUserID' => $userSubscription->subscriptionUserID,
                    'userID' => $user->userID,
                    'subscriptionID' => $subscription->subscriptionID,
                    'paymentMethodObjectTypeID' => $paymentMethodObjectTypeID,
                    'logTime' => TIME_NOW,
                    'transactionID' => $transactionID,
                    'logMessage' => $logMessage,
                    'transactionDetails' => \serialize($transactionDetails),
                ],
            ]);
            $action->executeAction();
        } catch (SystemException $e) {
            // log failure
            $action = new PaidSubscriptionTransactionLogAction([], 'create', [
                'data' => [
                    'subscriptionUserID' => $userSubscription?->subscriptionUserID,
                    'userID' => $user?->userID ?: null,
                    'subscriptionID' => $subscription?->subscriptionID ?: null,
                    'paymentMethodObjectTypeID' => $paymentMethodObjectTypeID,
                    'logTime' => TIME_NOW,
                    'transactionID' => $transactionID,
                    'logMessage' => $e->getMessage(),
                    'transactionDetails' => \serialize($transactionDetails),
                ],
            ]);
            $action->executeAction();
            throw $e;
        }
    }

    /**
     * The token is controlled by the client, the reversal of a payment that has never been
     * accepted must not affect the subscription of the user.
     *
     * @param int $paymentMethodObjectTypeID
     * @param mixed[] $transactionDetails
     * @throws SystemException
     */
    private function validateParentTransaction(
        $paymentMethodObjectTypeID,
        User $user,
        PaidSubscription $subscription,
        array $transactionDetails
    ): void {
        // PayPal always provides the id of the original payment, other payment methods do not.
        if (!isset($transactionDetails['parent_txn_id'])) {
            return;
        }

        $sql = "SELECT  COUNT(*)
                FROM    wcf1_paid_subscription_transaction_log
                WHERE   paymentMethodObjectTypeID = ?
                    AND transactionID = ?
                    AND userID = ?
                    AND subscriptionID = ?
                    AND logMessage = ?";
        $statement = WCF::getDB()->prepare($sql);
        $statement->execute([
            $paymentMethodObjectTypeID,
            $transactionDetails['parent_txn_id'],
            $user->userID,
            $subscription->subscriptionID,
            'payment completed',
        ]);
        if (!$statement->fetchSingleColumn()) {
            throw new SystemException('unknown parent transaction');
        }
    }
}
