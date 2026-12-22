<?php

namespace tests\unit;

use tests\TestCase;
use wcf\system\io\http\UntrustedUrlMiddleware;

final class UntrustedUrlTest extends TestCase
{
    public function testPublicAddressesAreAccepted(): void
    {
        foreach (['8.8.8.8', '100.63.255.255', '100.128.0.1', '172.32.0.1', '2001:4860:4860::8888'] as $address) {
            $this->assertTrue(UntrustedUrlMiddleware::isPublicAddress($address), $address);
        }
    }

    public function testOtherAddressesAreRejected(): void
    {
        $addresses = [
            '0.0.0.0', '10.0.0.1', '100.64.0.1', '127.0.0.1', '169.254.1.1', '172.16.0.1', '192.168.0.1',
            '198.18.0.1', '224.0.0.1', '255.255.255.255',
            '::', '::1', '::ffff:127.0.0.1', '64:ff9b::7f00:1', '2001::1', '2002:7f00:1::', 'fd00::1', 'fe80::1', 'ff02::1',
            '', 'localhost', '127.1',
        ];
        foreach ($addresses as $address) {
            $this->assertFalse(UntrustedUrlMiddleware::isPublicAddress($address), $address);
        }
    }
}
