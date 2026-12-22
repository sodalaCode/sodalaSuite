<?php

namespace tests\unit;

use tests\TestCase;
use wcf\util\DOMUtil;

final class DOMUtilTest extends TestCase
{
    public function testRelativePositionOfNodes(): void
    {
        $document = new \DOMDocument();
        $document->loadXML('<root><a/><b><c/><d/></b>text<e/><f><g/></f></root>');

        $names = ['a', 'c', 'd', 'e', 'g'];
        foreach ($names as $i => $first) {
            foreach ($names as $j => $second) {
                if ($i === $j) {
                    continue;
                }

                $this->assertSame(
                    $i < $j ? 'after' : 'before',
                    DOMUtil::getRelativePosition(
                        $document->getElementsByTagName($first)->item(0),
                        $document->getElementsByTagName($second)->item(0)
                    ),
                    "{$first} {$second}"
                );
            }
        }
    }
}
