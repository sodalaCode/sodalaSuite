<?php

namespace wcf\action;

use Laminas\Diactoros\Response\EmptyResponse;
use Laminas\Diactoros\Response\TextResponse;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use wcf\data\service\worker\ServiceWorkerEditor;
use wcf\data\service\worker\ServiceWorkerList;
use wcf\http\Helper;
use wcf\system\exception\PermissionDeniedException;
use wcf\system\WCF;

/**
 * @author      Olaf Braun
 * @copyright   2001-2024 WoltLab GmbH
 * @license     GNU Lesser General Public License <http://opensource.org/licenses/lgpl-license.php>
 * @since       6.1
 */
final class RegisterServiceWorkerAction implements RequestHandlerInterface
{
    /**
     * Maximum number of subscriptions per user.
     */
    private const MAXIMUM_SUBSCRIPTIONS = 25;

    #[\Override]
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        if ($request->getMethod() !== 'POST') {
            return new TextResponse('Unsupported', 400);
        }
        if (!WCF::getUser()->userID) {
            // Notifications are not supported for guests.
            throw new PermissionDeniedException();
        }
        $parameters = Helper::mapRequestBody(
            $request->getParsedBody(),
            <<<'EOT'
                array {
                    remove: bool,
                    endpoint: non-empty-string,
                    publicKey: non-empty-string,
                    authToken: non-empty-string,
                    contentEncoding: "aesgcm" | "aes128gcm",
                }
                EOT,
        );
        $serviceWorkerList = new ServiceWorkerList();
        $serviceWorkerList->getConditionBuilder()->add('userID = ?', [WCF::getUser()->userID]);
        if ($parameters["remove"]) {
            $serviceWorkerList->getConditionBuilder()->add('endpoint = ?', [$parameters['endpoint']]);
            $serviceWorkerList->getConditionBuilder()->add('publicKey = ?', [$parameters['publicKey']]);
            $serviceWorkerList->getConditionBuilder()->add('authToken = ?', [$parameters['authToken']]);
            $serviceWorkerList->readObjectIDs();
            ServiceWorkerEditor::deleteAll($serviceWorkerList->getObjectIDs());

            return new EmptyResponse();
        }

        // Push endpoints are always https; anything else is a request forgery attempt.
        if (\strtolower((string)\parse_url($parameters['endpoint'], \PHP_URL_SCHEME)) !== 'https') {
            return new TextResponse('Unsupported', 400);
        }

        $serviceWorkerList->readObjects();

        // Check if this service worker is already registered.
        foreach ($serviceWorkerList as $serviceWorker) {
            if ($serviceWorker->endpoint === $parameters['endpoint']) {
                // Update existing service worker
                $editor = new ServiceWorkerEditor($serviceWorker);
                $editor->update([
                    'publicKey' => $parameters['publicKey'],
                    'authToken' => $parameters['authToken'],
                    'contentEncoding' => $parameters['contentEncoding'],
                ]);
                return new EmptyResponse();
            }
        }

        // Every subscription causes a request for each notification. Discard the oldest
        // ones, because browsers do not reliably report expired subscriptions.
        $workerIDs = $serviceWorkerList->getObjectIDs();
        \sort($workerIDs);
        $obsoleteWorkerIDs = \array_slice($workerIDs, 0, -(self::MAXIMUM_SUBSCRIPTIONS - 1));
        if ($obsoleteWorkerIDs !== []) {
            ServiceWorkerEditor::deleteAll($obsoleteWorkerIDs);
        }

        ServiceWorkerEditor::fastCreate([
            'userID' => WCF::getUser()->userID,
            'endpoint' => $parameters['endpoint'],
            'publicKey' => $parameters['publicKey'],
            'authToken' => $parameters['authToken'],
            'contentEncoding' => $parameters['contentEncoding'],
        ]);

        return new EmptyResponse();
    }
}
