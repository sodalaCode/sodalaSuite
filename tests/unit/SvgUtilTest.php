<?php

namespace tests\unit;

use tests\TestCase;
use wcf\util\SvgUtil;

final class SvgUtilTest extends TestCase
{
    public function testStaticImagesAreAccepted(): void
    {
        foreach (
            [
                '<path d="M0 0h1v1"/>',
                '<style>.a{fill:red}</style><rect class="a" width="1" height="1"/>',
                '<defs><g id="a"/></defs><use xlink:href="#a"/><a href="https://example.com/"><g/></a>',
                '<image href="data:image/png;base64,AAAA"/>',
                '<circle r="1"><animate attributeName="r" values="1;2"/></circle>',
            ] as $content
        ) {
            $this->assertSame(true, SvgUtil::isSafe($this->getImage($content)), $content);
        }

        $this->assertSame(true, SvgUtil::isSafe(
            '<?xml version="1.0" encoding="UTF-8"?>'
            . '<!DOCTYPE svg PUBLIC "-//W3C//DTD SVG 1.1//EN" "http://www.w3.org/Graphics/SVG/1.1/DTD/svg11.dtd">'
            . $this->getImage('')
        ));
    }

    public function testActiveContentIsRejected(): void
    {
        foreach (
            [
                '<script>1</script>',
                '<x:script xmlns:x="http://www.w3.org/2000/svg">1</x:script>',
                '<h:script xmlns:h="http://www.w3.org/1999/xhtml">1</h:script>',
                '<foreignObject><p xmlns="http://www.w3.org/1999/xhtml"/></foreignObject>',
                '<g onclick="1"/>',
                '<g ONLOAD="1"/>',
                '<a href="javascript:1"/>',
                '<a xlink:href=" java&#10;script:1"/>',
                '<a href="data:text/html,1"/>',
                '<image href="data:image/svg+xml;base64,AAAA"/>',
                '<a><animate attributeName="href" to="javascript:1"/></a>',
                '<a><set attributeName="xlink:href" to="javascript:1"/></a>',
                '<g><set attributeName="onclick" to="1"/></g>',
                '<iframe src="https://example.com/"/>',
            ] as $content
        ) {
            $this->assertSame(false, SvgUtil::isSafe($this->getImage($content)), $content);
        }
    }

    public function testDocumentsThatHideContentAreRejected(): void
    {
        $this->assertSame(false, SvgUtil::isSafe(''));
        $this->assertSame(false, SvgUtil::isSafe('<svg xmlns="http://www.w3.org/2000/svg"><g></svg>'));
        $this->assertSame(false, SvgUtil::isSafe(
            '<?xml-stylesheet type="text/xsl" href="a.xml"?>' . $this->getImage('')
        ));
        $this->assertSame(false, SvgUtil::isSafe(
            '<!DOCTYPE svg [<!ENTITY a "&#60;script/>">]>' . $this->getImage('&a;')
        ));
        $this->assertSame(false, SvgUtil::isSafe(
            \mb_convert_encoding(
                '<?xml version="1.0" encoding="UTF-16"?>' . $this->getImage('<script>1</script>'),
                'UTF-16',
                'UTF-8'
            )
        ));
    }

    private function getImage(string $content): string
    {
        return '<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink">'
            . $content
            . '</svg>';
    }
}
