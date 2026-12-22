<?php

namespace tests\unit;

use tests\Environment;
use tests\TestCase;
use wcf\data\bbcode\attribute\BBCodeAttribute;
use wcf\data\bbcode\BBCode;
use wcf\data\bbcode\BBCodeCache;
use wcf\system\bbcode\HtmlBBCodeParser;
use wcf\system\html\node\AbstractHtmlNodeProcessor;
use wcf\system\html\output\HtmlOutputProcessor;
use wcf\util\StringUtil;

final class MessageOutputTest extends TestCase
{
    protected function tearDown(): void
    {
        Environment::reset();
    }

    public function testAttributesOfBBCodesAreEncoded(): void
    {
        $bbcode = new BBCode(null, ['bbcodeTag' => 'foo', 'htmlOpen' => 'b', 'htmlClose' => 'b', 'className' => '']);
        Environment::replaceSingleton(BBCodeCache::class, ['cachedBBCodes' => ['foo' => $bbcode]]);
        (new \ReflectionProperty($bbcode, 'attributes'))->setValue($bbcode, [
            new BBCodeAttribute(null, ['attributeNo' => 0, 'attributeHtml' => 'title="%s"']),
        ]);

        $this->assertStringContainsString(
            '<b title="&quot; onmouseover=&quot;alert(1)">',
            HtmlBBCodeParser::getInstance()->getHtmlOutput(
                'foo',
                ['" onmouseover="alert(1)'],
                (new \DOMDocument())->createElement('woltlab-metacode')
            )
        );
    }

    /**
     * Script tags are relocated by searching for them in the generated page.
     */
    public function testAttributesDoNotContainTags(): void
    {
        $processor = new class extends AbstractHtmlNodeProcessor {
            #[\Override]
            public function process() {}
        };

        foreach (['<!-- <script>foo</script> -->', '&{<script>foo</script>};', '<script>'] as $value) {
            $processor->load(
                Environment::create(HtmlOutputProcessor::class),
                '<p title="' . StringUtil::encodeHTML($value) . '">bar</p>'
            );
            $html = $processor->getHtml();

            $this->assertStringNotContainsString('<script>', $html);
            $this->assertStringContainsString('&lt;script&gt;', $html);
        }
    }

    public function testTruncatedMessagesKeepAttributes(): void
    {
        $this->assertSame(
            '<b title="a>b">foo</b>' . StringUtil::HELLIP,
            StringUtil::truncateHTML('<b title="a>b">foo bar</b> baz', 5)
        );
        $this->assertSame('<b>foo</b>', StringUtil::truncateHTML('<b>foo</b>', 5));
    }
}
