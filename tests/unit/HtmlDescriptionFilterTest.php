<?php

namespace tests\unit;

use tests\TestCase;
use wcf\system\html\HtmlDescriptionFilter;

final class HtmlDescriptionFilterTest extends TestCase
{
    public function testFormattingIsPreserved(): void
    {
        foreach (
            [
                'plain text',
                '<strong>a</strong> <em>b</em><br />c',
                '<a href="https://example.com/">a</a>',
                '<span class="badge">%s</span>',
                '<ul><li>a</li></ul>',
                '<mark>a</mark>',
            ] as $html
        ) {
            $this->assertSame($html, HtmlDescriptionFilter::filter($html));
        }

        $this->assertSame('a &amp; b', HtmlDescriptionFilter::filter('a &amp; b'));
        $this->assertSame(
            '<span style="color:#FF0000;">%s</span>',
            HtmlDescriptionFilter::filter('<span style="color: red">%s</span>')
        );
    }

    public function testActiveContentIsRemoved(): void
    {
        $this->assertSame('ab', HtmlDescriptionFilter::filter('a<script>1</script>b'));
        $this->assertSame('<b>a</b>', HtmlDescriptionFilter::filter('<b onclick="1">a</b>'));
        $this->assertSame('<a>a</a>', HtmlDescriptionFilter::filter('<a href="javascript:1">a</a>'));
        $this->assertSame('a', HtmlDescriptionFilter::filter('a<iframe src="https://example.com/"></iframe>'));
        $this->assertSame('a', HtmlDescriptionFilter::filter('a<svg onload="1"></svg>'));
    }
}
