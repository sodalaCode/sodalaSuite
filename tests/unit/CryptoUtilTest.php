<?php

namespace tests\unit;

use tests\TestCase;
use wcf\util\CryptoUtil;

final class CryptoUtilTest extends TestCase
{
    public function testSignedStringCanBeRead(): void
    {
        foreach (['', '0', 'https://www.example.com/?a=b-c', "\0\xFF binary", 'ä'] as $value) {
            $this->assertSame($value, CryptoUtil::getValueFromSignedString(CryptoUtil::createSignedString($value)));
        }
    }

    public function testManipulatedStringIsRejected(): void
    {
        $signedString = CryptoUtil::createSignedString('foo');
        [$signature, $value] = \explode('-', $signedString);

        $manipulated = [
            '',
            '-',
            $signature,
            $signature . '-',
            '-' . $value,
            $signature . '-' . \base64_encode('bar'),
            $signature . '-not base64!',
            \str_repeat('0', 64) . '-' . $value,
            \substr($signedString, 1),
            $signedString . 'AAAA',
        ];
        foreach ($manipulated as $string) {
            $this->assertSame(null, CryptoUtil::getValueFromSignedString($string), $string);
        }
    }

    public function testSignatureDependsOnTheSecret(): void
    {
        $this->assertSame(\hash_hmac('sha256', 'foo', \SIGNATURE_SECRET), CryptoUtil::getSignature('foo'));
    }
}
