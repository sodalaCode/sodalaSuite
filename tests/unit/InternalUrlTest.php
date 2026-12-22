<?php

namespace tests\unit;

use tests\Environment;
use tests\TestCase;
use wcf\system\application\ApplicationHandler;
use wcf\system\user\authentication\LoginRedirect;
use wcf\system\WCF;

/**
 * Every redirect target that is supplied by the client is checked using
 * `ApplicationHandler::isInternalURL()`, a wrong result is an open redirect.
 */
final class InternalUrlTest extends TestCase
{
    /**
     * These URLs are resolved to a different host or are not navigable by http(s) at all.
     */
    private const EXTERNAL_URLS = [
        'https://evil.example/',
        'https://example.com/',
        'https://www.example.com.evil.example/',
        'https://www.example.com@evil.example/',
        'https://evil.example#www.example.com',
        'https://evil.example?www.example.com',
        // Scheme-relative.
        '//evil.example',
        '///evil.example',
        // Browsers accept any number of slashes after the scheme.
        'http:evil.example',
        'https:/evil.example',
        'http:///evil.example',
        'https:////evil.example',
        // Browsers treat a backslash as a slash.
        '\\\\evil.example',
        '/\\evil.example',
        'https://evil.example\\@www.example.com/',
        // Browsers strip C0 controls and spaces around the URL and remove tabs and line breaks.
        " https://evil.example",
        "\x01//evil.example",
        "/\t/evil.example",
        "/\n/evil.example",
        "ht\ntps://evil.example",
        // Not a URL of this website in any case.
        'javascript:alert(1)',
        "java\tscript:alert(1)",
        'data:text/html,foo',
        'mailto:foo@www.example.com',
    ];

    private const INTERNAL_URLS = [
        'https://www.example.com',
        'https://www.example.com/foo/?bar=https://evil.example',
        'http://WWW.EXAMPLE.COM/',
        '/foo/',
        'index.php?foo/',
        '',
    ];

    protected function tearDown(): void
    {
        Environment::reset();
    }

    public function testExternalUrlsAreDetected(): void
    {
        foreach (self::EXTERNAL_URLS as $url) {
            $this->assertFalse(ApplicationHandler::getInstance()->isInternalURL($url), $url);
        }
    }

    public function testInternalUrlsAreDetected(): void
    {
        foreach (self::INTERNAL_URLS as $url) {
            $this->assertTrue(ApplicationHandler::getInstance()->isInternalURL($url), $url);
        }
    }

    public function testLoginDoesNotRedirectToExternalUrls(): void
    {
        foreach (self::EXTERNAL_URLS as $url) {
            LoginRedirect::setUrl($url);
            $this->assertSame(null, WCF::getSession()->getVar(LoginRedirect::SESSION_VAR_KEY), $url);
        }

        LoginRedirect::setUrl('https://www.example.com/foo/');
        $this->assertSame('https://www.example.com/foo/', LoginRedirect::getUrl());
        $this->assertSame(null, WCF::getSession()->getVar(LoginRedirect::SESSION_VAR_KEY));
    }
}
