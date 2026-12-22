<?php

namespace tests\unit;

use tests\Environment;
use tests\TestCase;
use wcf\system\language\I18nHandler;

final class I18nHandlerTest extends TestCase
{
    protected function tearDown(): void
    {
        Environment::reset();
    }

    /**
     * The ids of the languages are output as part of the JavaScript code.
     */
    public function testUnknownLanguagesAreIgnored(): void
    {
        $handler = I18nHandler::getInstance();
        $handler->register('foo');
        $handler->register('bar');
        $handler->readValues([
            'foo_i18n' => [1 => ' value ', 2 => 'unknown language', '1:alert(1)' => 'foo'],
            'bar_i18n' => [1 => ['array']],
        ]);

        $this->assertSame([1 => 'value'], $handler->getValues('foo'));
        $this->assertSame([], $handler->getValues('bar'));
    }
}
