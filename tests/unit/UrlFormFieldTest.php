<?php

namespace tests\unit;

use tests\TestCase;
use wcf\system\form\builder\field\UrlFormField;

final class UrlFormFieldTest extends TestCase
{
    public function testAbsoluteHttpUrlsAreAccepted(): void
    {
        foreach (['https://example.com', 'http://example.com/foo?bar=1#baz', 'HTTPS://example.com/'] as $url) {
            $this->assertSame([], $this->validate($url), $url);
        }
    }

    public function testOtherValuesAreRejected(): void
    {
        $urls = [
            'javascript:alert(1)',
            'JaVaScRiPt:alert(1)',
            "java\tscript:alert(1)",
            'data:text/html,foo',
            'vbscript:foo',
            'ftp://example.com',
            '/foo',
            '//example.com',
            'example.com',
            'http://',
            ' https://example.com',
        ];
        foreach ($urls as $url) {
            $this->assertSame(['invalid'], $this->validate($url), $url);
        }
    }

    /**
     * @return string[]
     */
    private function validate(string $url): array
    {
        $field = UrlFormField::create('url');
        $field->value($url);
        $field->validate();

        return \array_map(static fn($error) => $error->getType(), $field->getValidationErrors());
    }
}
