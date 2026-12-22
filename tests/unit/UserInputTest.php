<?php

namespace tests\unit;

use tests\TestCase;
use wcf\system\email\EmailGrammar;
use wcf\system\email\Mailbox;
use wcf\util\UserUtil;

final class UserInputTest extends TestCase
{
    public function testValidUsernames(): void
    {
        foreach (['Alice', 'Jürgen Müller', 'アリス', "\u{1F600}abc"] as $username) {
            $this->assertTrue(UserUtil::isValidUsername($username), $username);
        }
    }

    public function testInvalidUsernames(): void
    {
        $usernames = [
            '',
            'foo,bar',
            "foo\nbar",
            "foo\0bar",
            "foo\x1Fbar",
            "foo\x7Fbar",
            "foo\u{85}bar",
            "foo\xFFbar",
        ];
        foreach ($usernames as $username) {
            $this->assertFalse(UserUtil::isValidUsername($username), \bin2hex($username));
        }
    }

    public function testEmailAddressesCannotContainFurtherHeaders(): void
    {
        $this->assertSame('foo@example.com', Mailbox::filterAddress('foo@example.com'));

        $addresses = [
            '',
            'foo',
            "foo@example.com\n",
            "foo@example.com\r\nBcc: bar@example.com",
            "foo\r\n @example.com",
            'foo bar@example.com',
            'foo@example.com, bar@example.com',
        ];
        foreach ($addresses as $address) {
            $this->assertThrows(
                \DomainException::class,
                static fn() => Mailbox::filterAddress($address),
                \json_encode($address)
            );
        }
    }

    public function testEmailHeadersAreEncoded(): void
    {
        $values = [
            'foo' => 'foo',
            'foo "bar"' => '=?UTF-8?Q?foo_=22bar=22?=',
            "foo\n" => '=?UTF-8?Q?foo=0A?=',
            "foo\r\nBcc: bar" => '=?UTF-8?Q?foo=0D=0ABcc=3A_bar?=',
        ];
        foreach ($values as $value => $expected) {
            $this->assertSame($expected, EmailGrammar::encodeHeader($value));
        }
    }
}
