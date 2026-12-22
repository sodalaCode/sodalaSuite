<?php

namespace wcf\system\io\http;

use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Promise\Create;
use GuzzleHttp\Promise\PromiseInterface;
use GuzzleHttp\Psr7\Utils;
use GuzzleHttp\RequestOptions;
use Psr\Http\Message\RequestInterface;
use wcf\system\application\ApplicationHandler;

/**
 * Guzzle middleware for requests to urls that are controlled by users.
 *
 * Connections are only established to public addresses, because the server may
 * have access to services that are not meant to be available for everyone. The
 * hostname is resolved once and the validated addresses are handed over to curl,
 * otherwise the nameserver could return a different address the second time.
 *
 * It must be the last middleware of the stack in order to be invoked for every
 * redirect.
 *
 * @since 6.2
 */
final class UntrustedUrlMiddleware
{
    /**
     * Ranges that are not covered by the flags of `filter_var()`.
     */
    private const NON_PUBLIC_RANGES = [
        // Shared address space, used by overlay networks and the metadata services of cloud providers.
        ['100.64.0.0', 10],
        ['192.0.0.0', 24],
        ['198.18.0.0', 15],
        ['224.0.0.0', 4],
        // Teredo and 6to4 embed an IPv4 address.
        ['2001::', 32],
        ['2002::', 16],
    ];

    public function __construct(
        private readonly int $maximumSize
    ) {
    }

    public function __invoke(callable $handler): \Closure
    {
        return function (RequestInterface $request, array $options) use ($handler): PromiseInterface {
            $uri = $request->getUri();
            $host = \trim($uri->getHost(), '[]');
            $isAddress = \filter_var($host, \FILTER_VALIDATE_IP) !== false;

            // Our own pages are public, but the hostname may resolve to an internal address.
            // This does not apply to other services on the same host.
            $isOwnPage = $uri->getPort() === null
                && ApplicationHandler::getInstance()->isInternalURL($uri->__toString());
            if (!$isOwnPage) {
                if ($isAddress) {
                    $addresses = [$host];
                } elseif (!empty($options[RequestOptions::PROXY])) {
                    // The proxy resolves the hostname and is responsible for the connection.
                    $addresses = null;
                } else {
                    $addresses = $this->resolve($host);
                }

                if ($addresses !== null) {
                    $addresses = \array_filter($addresses, self::isPublicAddress(...));
                    if ($addresses === []) {
                        return Create::rejectionFor(new ConnectException(
                            "Refusing to connect to a host without a public address.",
                            $request
                        ));
                    }

                    if (!$isAddress) {
                        $options['curl'][\CURLOPT_RESOLVE] = [\sprintf(
                            '%s:%d:%s',
                            $host,
                            $uri->getPort() ?? ($uri->getScheme() === 'https' ? 443 : 80),
                            \implode(',', \array_map(
                                static fn (string $address) => \str_contains($address, ':') ? "[{$address}]" : $address,
                                $addresses
                            ))
                        )];
                    }
                }
            }

            // A streamed response has a timeout per read operation instead of a total timeout.
            $options[RequestOptions::STREAM] = false;
            $options[RequestOptions::SINK] = new SizeLimitedStream(
                Utils::streamFor(Utils::tryFopen('php://temp', 'w+')),
                $this->maximumSize
            );

            return $handler($request, $options);
        };
    }

    /**
     * @return list<string>
     */
    private function resolve(string $host): array
    {
        $addresses = @\gethostbynamel($host) ?: [];
        foreach (@\dns_get_record($host, \DNS_AAAA) ?: [] as $record) {
            $addresses[] = $record['ipv6'];
        }

        return $addresses;
    }

    public static function isPublicAddress(string $address): bool
    {
        $isPublic = \filter_var(
            $address,
            \FILTER_VALIDATE_IP,
            \FILTER_FLAG_NO_PRIV_RANGE | \FILTER_FLAG_NO_RES_RANGE
        ) !== false;
        if (!$isPublic) {
            return false;
        }

        $binary = \inet_pton($address);
        if ($binary === false) {
            return false;
        }

        // Global unicast addresses are limited to `2000::/3`. Everything else is either
        // not routed on the internet or embeds an IPv4 address.
        if (\strlen($binary) === 16 && (\ord($binary[0]) & 0xE0) !== 0x20) {
            return false;
        }

        foreach (self::NON_PUBLIC_RANGES as [$network, $prefixLength]) {
            if (self::isInRange($binary, \inet_pton($network), $prefixLength)) {
                return false;
            }
        }

        return true;
    }

    private static function isInRange(string $address, string $network, int $prefixLength): bool
    {
        if (\strlen($address) !== \strlen($network)) {
            return false;
        }

        $bytes = \intdiv($prefixLength, 8);
        if (\strncmp($address, $network, $bytes) !== 0) {
            return false;
        }

        $bits = $prefixLength % 8;
        if ($bits === 0) {
            return true;
        }

        $mask = (0xFF << (8 - $bits)) & 0xFF;

        return (\ord($address[$bytes]) & $mask) === (\ord($network[$bytes]) & $mask);
    }
}
