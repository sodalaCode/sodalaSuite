<?php

namespace tests\unit;

use tests\TestCase;
use wcf\system\html\input\filter\MessageHtmlInputFilter;

/**
 * Covers the configuration of HTML Purifier, not the library itself.
 */
final class MessageHtmlInputFilterTest extends TestCase
{
    public function testActiveContentIsRemoved(): void
    {
        $html = [
            '<p onclick="alert(1)">foo</p>' => '<p>foo</p>',
            '<script>alert(1)</script>foo' => 'foo',
            '<svg><script>alert(1)</script></svg>foo' => 'foo',
            '<iframe src="https://evil.example"></iframe>foo' => 'foo',
            '<form action="https://evil.example"><input name="foo"></form>foo' => 'foo',
            '<a href="javascript:alert(1)">foo</a>' => '<a>foo</a>',
            '<a href="data:text/html;base64,PHNjcmlwdD4=">foo</a>' => '<a>foo</a>',
            '<img src="javascript:alert(1)">foo' => 'foo',
            '<p style="background:url(https://evil.example);position:fixed;color:#f00">foo</p>'
                => '<p style="color:#f00;">foo</p>',
            '<woltlab-quote data-author="foo" data-link="javascript:alert(1)">foo</woltlab-quote>'
                => '<woltlab-quote data-author="foo">foo</woltlab-quote>',
        ];
        foreach ($html as $input => $expected) {
            $this->assertSame($expected, $this->filter($input), $input);
        }
    }

    public function testValuesCannotTerminateAttributes(): void
    {
        $this->assertSame(
            '<woltlab-quote data-author="&quot; onmouseover=&quot;alert(1)">foo</woltlab-quote>',
            $this->filter('<woltlab-quote data-author=\'" onmouseover="alert(1)\'>foo</woltlab-quote>')
        );
    }

    public function testMessageContentIsKept(): void
    {
        $html = [
            '<p>foo <a href="https://example.com/?foo=1&amp;bar=2">bar</a></p>',
            '<p><a href="steam://run/1">foo</a>, <a href="ts3server://example.com">bar</a></p>',
            '<p><mark class="marker-yellow">foo</mark></p>',
            '<woltlab-metacode data-name="user" data-attributes="WzFd">foo</woltlab-metacode>',
        ];
        foreach ($html as $value) {
            $this->assertSame($value, $this->filter($value));
        }
    }

    private function filter(string $html): string
    {
        static $filter = null;

        // The cache of HTML Purifier is located within the source code.
        $filter ??= new class extends MessageHtmlInputFilter {
            #[\Override]
            protected function setAttributeDefinitions(\HTMLPurifier_Config $config)
            {
                $config->set('Cache.DefinitionImpl', null);

                parent::setAttributeDefinitions($config);
            }
        };

        return $filter->apply($html);
    }
}
