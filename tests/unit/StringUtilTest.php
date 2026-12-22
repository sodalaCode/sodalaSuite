<?php

namespace tests\unit;

use tests\TestCase;
use wcf\util\StringUtil;

final class StringUtilTest extends TestCase
{
    public function testEncodeHtml(): void
    {
        $this->assertSame(
            '&lt;a href=&quot;&#039;&quot;&gt;&amp;amp;&lt;/a&gt;',
            StringUtil::encodeHTML('<a href="\'">&amp;</a>')
        );
        $this->assertSame('', StringUtil::encodeHTML(null));

        // Invalid UTF-8 must be replaced, `htmlspecialchars()` returns an empty string by default.
        $this->assertSame("a\u{FFFD}&lt;", StringUtil::encodeHTML("a\xFF<"));
    }

    public function testEncodeJs(): void
    {
        $this->assertSame(
            '\\\'\\"\\\\\\n\\n\\u003C\\/script>',
            StringUtil::encodeJS("'\"\\\r\n\n</script>")
        );
    }

    public function testStripHtml(): void
    {
        $this->assertSame('foo bar', StringUtil::stripHTML('<p class="a>b">foo <br/>bar</p>'));
        $this->assertSame('ab', StringUtil::stripHTML("a<!-- <b>\n</b> -->b"), 'comment with multiple lines');
        $this->assertSame('1 < 2 > 1', StringUtil::stripHTML('1 < 2 > 1'));

        $this->assertSame(
            '<' . \str_repeat('a="', 20_001),
            StringUtil::stripHTML('<' . \str_repeat('a="', 20_001)),
            'unclosed tag'
        );
        $this->assertSame(\PREG_NO_ERROR, \preg_last_error());
    }

    public function testIsUtf8(): void
    {
        foreach (['', 'foo', "ä\n€\u{1F600}", \str_repeat('ä', 100_000)] as $string) {
            $this->assertTrue(StringUtil::isUTF8($string), \mb_substr($string, 0, 10));
            $this->assertSame(\PREG_NO_ERROR, \preg_last_error());
        }

        // The last one exhausts the limits of PCRE if the repetition is able to backtrack.
        foreach (["\xFF", "\xC0\x80", "\xED\xA0\x80", \str_repeat('foo ', 10_000) . "\xFF"] as $string) {
            $this->assertFalse(StringUtil::isUTF8($string), \bin2hex(\substr($string, 0, 10)));
            $this->assertSame(\PREG_NO_ERROR, \preg_last_error());
        }
    }

    public function testTrim(): void
    {
        $this->assertSame('foo bar', StringUtil::trim(" \t\n\u{00A0}\u{200B}\u{202E}foo bar\u{3000}\u{2029}\0"));

        // Would be displayed as an empty string.
        foreach (["\u{200B}", "\u{2800}\u{3164}", "\u{FEFF}\u{00AD}"] as $string) {
            $this->assertSame('', StringUtil::trim($string), \json_encode($string));
        }

        // Zero-width joiners are part of regular characters.
        $this->assertSame("\u{1F468}\u{200D}\u{1F469}", StringUtil::trim("\u{1F468}\u{200D}\u{1F469}"));
    }

    public function testAnchorTag(): void
    {
        $this->assertSame(
            '<a href="https://evil.example/&quot;&gt;" class="externalURL" rel="nofollow ugc">&lt;b&gt;</a>',
            StringUtil::getAnchorTag('https://evil.example/">', '<b>', isUgc: true)
        );
        $this->assertSame(
            '<a href="https://evil.example/&lt;b&gt;" class="externalURL" rel="nofollow">evil.example/&lt;b&gt;</a>',
            StringUtil::getAnchorTag('https://evil.example/<b>', encodeTitle: false)
        );
    }
}
