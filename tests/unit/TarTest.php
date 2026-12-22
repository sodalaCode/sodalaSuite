<?php

namespace tests\unit;

use tests\TestCase;
use wcf\system\exception\SystemException;
use wcf\system\io\Tar;

final class TarTest extends TestCase
{
    public function testReadArchive(): void
    {
        $content = \str_repeat('foo', 1_000);
        $filename = $this->write(
            $this->createEntry('foo.txt', $content) . $this->createEntry('bar/baz.txt', 'bar') . \str_repeat("\0", 1024)
        );

        foreach ([$filename, $this->write(\gzencode(\file_get_contents($filename)))] as $archive) {
            $tar = new Tar($archive);
            $this->assertSame(['foo.txt', 'bar/baz.txt'], \array_column($tar->getContentList(), 'filename'));
            $this->assertSame($content, $tar->extractToString('foo.txt'));
            $this->assertSame('bar', $tar->extractToString('bar/baz.txt'));
            $this->assertSame($content, \implode('', \iterator_to_array($tar->extractToChunks('foo.txt', 1_000))));
        }
    }

    /**
     * Other tools do not show these files, they must not be installed either.
     */
    public function testContentAfterTheEndOfTheArchiveIsIgnored(): void
    {
        $tar = new Tar($this->write(
            $this->createEntry('foo.txt', 'foo') . \str_repeat("\0", 1024) . $this->createEntry('hidden.php', 'bar')
        ));

        $this->assertSame(['foo.txt'], \array_column($tar->getContentList(), 'filename'));
        $this->assertThrows(SystemException::class, static fn() => $tar->extractToString('hidden.php'));
    }

    private function createEntry(string $filename, string $content): string
    {
        $header = \str_pad($filename, 100, "\0")
            . "0000644\0" . "0000000\0" . "0000000\0"
            . \sprintf("%011o\0", \strlen($content)) . \sprintf("%011o\0", 0)
            . '        ' . '0' . \str_repeat("\0", 100) . "ustar\0" . '00' . \str_repeat("\0", 247);
        $checksum = \sprintf("%06o\0 ", \array_sum(\unpack('C*', $header)));

        return \substr_replace($header, $checksum, 148, 8)
            . \str_pad($content, 512 * (int)\ceil(\strlen($content) / 512), "\0");
    }

    private function write(string $data): string
    {
        $filename = \tempnam(\TMP_DIR, 'tar');
        \file_put_contents($filename, $data);

        return $filename;
    }
}
