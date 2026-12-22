<?php

namespace tests\unit;

use tests\Environment;
use tests\TestCase;
use wcf\system\application\ApplicationHandler;
use wcf\system\user\authentication\LoginRedirect;
use wcf\system\WCF;

final class InternalUrlSchemeTest extends TestCase
{
    protected function tearDown(): void
    {
        Environment::reset();
    }

    /**
     * The host is part of a comment that is followed by code.
     */
    public function testHostIsIgnoredForOtherSchemes(): void
    {
        foreach (
            [
                'javascript://www.example.com/%0aalert(1)',
                'JavaScript://www.example.com/%0aalert(1)',
                'data://www.example.com/,foo',
            ] as $url
        ) {
            $this->assertFalse(ApplicationHandler::getInstance()->isInternalURL($url), $url);

            LoginRedirect::setUrl($url);
            $this->assertSame(null, WCF::getSession()->getVar(LoginRedirect::SESSION_VAR_KEY), $url);
        }
    }
}
