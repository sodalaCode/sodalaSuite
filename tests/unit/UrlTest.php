<?php

namespace tests\unit;

use tests\TestCase;
use wcf\util\Url;

final class UrlTest extends TestCase
{
    public function testIsRequiresAnAbsoluteUrl(): void
    {
        $this->assertTrue(Url::is('https://www.example.com/foo?bar=1#baz'));

        foreach (['', '/foo', 'www.example.com', '//www.example.com', 'https://'] as $url) {
            $this->assertFalse(Url::is($url), $url);
        }
    }

    public function testMissingComponentsAreEmpty(): void
    {
        $url = Url::parse('https://www.example.com/foo');
        $this->assertSame('https', $url['scheme']);
        $this->assertSame('www.example.com', $url[\PHP_URL_HOST]);
        $this->assertSame('/foo', $url['path']);
        $this->assertSame('', $url['query']);
        $this->assertSame(0, $url['port']);
        $this->assertFalse(isset($url['query']));

        $this->assertThrows(\RuntimeException::class, static fn() => $url['hostname']);
    }

    public function testMalformedUrlsHaveNoHost(): void
    {
        foreach (['http:///www.example.com', '///www.example.com', 'https://'] as $url) {
            $this->assertSame('', Url::parse($url)['host'], $url);
        }
    }

    public function testContains(): void
    {
        $components = [\PHP_URL_SCHEME, \PHP_URL_HOST];
        $this->assertTrue(Url::contains('https://www.example.com', $components));
        $this->assertFalse(Url::contains('//www.example.com', $components));
        $this->assertFalse(Url::contains('/foo', $components));
    }

    public function testHostnameMatcher(): void
    {
        $matcher = Url::getHostnameMatcher(['example.com', '*.example.net', '*', '*.', 'a.*.example.org']);

        foreach (['example.com', 'EXAMPLE.com', 'example.net', 'www.example.net', 'a.b.Example.NET'] as $hostname) {
            $this->assertTrue($matcher($hostname), $hostname);
        }

        $rejected = [
            '',
            'www.example.com',
            'example.com.evil.example',
            'evil-example.net',
            'example.net.evil.example',
            'a.b.example.org',
        ];
        foreach ($rejected as $hostname) {
            $this->assertFalse($matcher($hostname), $hostname);
        }
    }
}
