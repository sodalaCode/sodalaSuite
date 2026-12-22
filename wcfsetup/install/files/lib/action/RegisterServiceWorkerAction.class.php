<?php

namespace wcf\action;

use GuzzleHttp\Psr7\Exception\MalformedUriException;
use GuzzleHttp\Psr7\Uri;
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

    /**
     * Hosts of the push services that are operated by the browser vendors.
     */
    private const PUSH_SERVICES = [
        'android.googleapis.com',
        'fcm.googleapis.com',
        'jmt17.google.com',
        '*.notify.windows.com',
        '*.push.apple.com',
        '*.push.services.mozilla.com',
    ];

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

        if (!$this->isPushService($parameters['endpoint'])) {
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

    /**
     * Returns true if the endpoint belongs to one of the known push services, any other value
     * is an attempt to send requests to an arbitrary server.
     */
    private function isPushService(string $endpoint): bool
    {
        try {
            $uri = new Uri($endpoint);
        } catch (MalformedUriException) {
            return false;
        }

        if ($uri->getScheme() !== 'https' || $uri->getUserInfo() !== '' || $uri->getPort() !== null) {
            return false;
        }

        foreach (self::PUSH_SERVICES as $host) {
            if ($host === $uri->getHost()) {
                return true;
            }

            if (\str_starts_with($host, '*') && \str_ends_with($uri->getHost(), \substr($host, 1))) {
                return true;
            }
        }

        return false;
    }
}
