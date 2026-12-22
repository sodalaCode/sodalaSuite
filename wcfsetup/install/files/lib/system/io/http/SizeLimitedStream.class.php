<?php

namespace wcf\system\io\http;

use GuzzleHttp\Psr7\StreamDecoratorTrait;
use Psr\Http\Message\StreamInterface;

/**
 * Accepts a limited number of bytes, exceeding the limit causes curl to abort
 * the transfer. The limit applies to the decompressed data.
 *
 * @since 6.2
 */
final class SizeLimitedStream implements StreamInterface
{
    use StreamDecoratorTrait;

    private int $size = 0;

    public function __construct(
        private readonly StreamInterface $stream,
        private readonly int $maximumSize
    ) {
    }

    public function write($string): int
    {
        $this->size += \strlen($string);
        if ($this->size > $this->maximumSize) {
            return 0;
        }

        return $this->stream->write($string);
    }
}
