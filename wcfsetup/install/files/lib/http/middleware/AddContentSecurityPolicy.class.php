<?php

namespace wcf\http\middleware;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use wcf\http\LegacyPlaceholderResponse;

/**
 * Adds a basic 'content-security-policy' that prevents injected markup from changing the base
 * url of a page or from embedding plugins.
 *
 * @since   6.2
 */
final class AddContentSecurityPolicy implements MiddlewareInterface
{
    private const HEADER_NAME = 'content-security-policy';

    private const POLICY = "object-src 'none'; base-uri 'self'";

    #[\Override]
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        // Also set the header using the regular `\header()` call, because we might receive a
        // LegacyPlaceholderResponse and we also need to protect requests to legacy controllers.
        // If a proper PSR-7 response is returned the header will be removed again and set on
        // the response object. A controller is able to replace it with a stricter policy.
        \header(self::HEADER_NAME . ': ' . self::POLICY);

        $response = $handler->handle($request);

        if ($response instanceof LegacyPlaceholderResponse) {
            return $response;
        }

        \header_remove(self::HEADER_NAME);

        if ($response->hasHeader(self::HEADER_NAME)) {
            return $response;
        }

        return $response->withHeader(self::HEADER_NAME, self::POLICY);
    }
}
