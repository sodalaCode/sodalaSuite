<?php

namespace tests\unit;

use tests\TestCase;
use wcf\util\FileUtil;

final class FileUtilTest extends TestCase
{
    public function testLinkRegex(): void
    {
        $links = [
            'foo https://example.com/bar?a=1&b=2#c, baz' => 'https://example.com/bar?a=1&b=2#c',
            'www.example.com.' => 'www.example.com',
            '(https://example.com/foo_(bar))' => 'https://example.com/foo_(bar)',
            '»https://example.com/λ« foo' => 'https://example.com/λ',
            '詳細はhttp://example.com' => 'http://example.com',
            'https://example.com' . \str_repeat('.', 1_000) => 'https://example.com',
            'https://example.com' . \str_repeat('(', 1_000) => 'https://example.com',
        ];
        foreach ($links as $text => $expected) {
            $this->assertSame(1, \preg_match(FileUtil::LINK_REGEX, $text, $matches), $text);
            $this->assertSame($expected, $matches[1]);
        }

        $this->assertSame(0, \preg_match(FileUtil::LINK_REGEX, 'example.com ftp://example.com xhttps://'));
    }

    public function testEndsWithAllowedExtension(): void
    {
        $this->assertTrue(FileUtil::endsWithAllowedExtension('foo.PNG', ['.jpg', '.png']));
        $this->assertTrue(FileUtil::endsWithAllowedExtension('foo.anything', ['*']));

        foreach (['foo.php', 'foo.png.php', 'png', 'foopng'] as $filename) {
            $this->assertFalse(FileUtil::endsWithAllowedExtension($filename, ['.jpg', '.png']), $filename);
        }
    }

    public function testGetRealPath(): void
    {
        $this->assertSame('/var/www/', FileUtil::getRealPath('/var/www/./html/../'));
        $this->assertSame('../foo', FileUtil::getRealPath('bar/../../foo'));
    }
}
