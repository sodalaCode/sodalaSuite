<?php

namespace tests\structure;

use tests\SourceCode;
use tests\TestCase;

final class ClassTest extends TestCase
{
    /**
     * Detects classes that are incompatible with their parent class or an interface. This is
     * a fatal error, PHP reports the affected file and terminates the script.
     */
    public function testEveryClassCanBeLoaded(): void
    {
        $problems = [];
        foreach (SourceCode::getClassNames() as $className) {
            // This separate application defines constants that conflict with those of the suite.
            if ($className === 'wcf\system\WCFSetup') {
                continue;
            }

            if (!\class_exists($className) && !\interface_exists($className) && !\trait_exists($className)) {
                $problems[] = $className;
            }
        }

        $this->assertNoProblems($problems, 'The file does not contain the class');
    }
}
