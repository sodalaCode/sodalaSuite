<?php

namespace tests;

/**
 * Base class for the tests in this directory.
 *
 * The assertions behave like those of PHPUnit with the same name, a test can be moved
 * to PHPUnit by replacing this class.
 */
abstract class TestCase
{
    private int $assertionCount = 0;

    /**
     * Executed before each test.
     */
    protected function setUp(): void {}

    /**
     * Executed after each test, regardless of its result.
     */
    protected function tearDown(): void {}

    /**
     * Runs a single test method and returns the number of assertions.
     */
    final public function run(string $method): int
    {
        $this->assertionCount = 0;
        $this->setUp();

        try {
            $this->{$method}();
        } finally {
            $this->tearDown();
        }

        return $this->assertionCount;
    }

    final protected function assertSame(mixed $expected, mixed $actual, string $message = ''): void
    {
        $this->assertionCount++;

        if ($expected !== $actual) {
            throw new AssertionFailed(\sprintf(
                "%sexpected %s\n        but got  %s",
                $message !== '' ? $message . ': ' : '',
                self::export($expected),
                self::export($actual),
            ));
        }
    }

    final protected function assertTrue(mixed $actual, string $message = ''): void
    {
        $this->assertSame(true, $actual, $message);
    }

    final protected function assertFalse(mixed $actual, string $message = ''): void
    {
        $this->assertSame(false, $actual, $message);
    }

    final protected function assertStringContainsString(string $needle, string $haystack, string $message = ''): void
    {
        $this->assertionCount++;

        if (!\str_contains($haystack, $needle)) {
            throw new AssertionFailed(\sprintf(
                "%sexpected %s\n        to contain %s",
                $message !== '' ? $message . ': ' : '',
                self::export($haystack),
                self::export($needle),
            ));
        }
    }

    final protected function assertStringNotContainsString(string $needle, string $haystack, string $message = ''): void
    {
        $this->assertionCount++;

        if (\str_contains($haystack, $needle)) {
            throw new AssertionFailed(\sprintf(
                "%sexpected %s\n        not to contain %s",
                $message !== '' ? $message . ': ' : '',
                self::export($haystack),
                self::export($needle),
            ));
        }
    }

    /**
     * Asserts that a list of problems is empty and reports all of them at once.
     *
     * @param string[] $problems
     */
    final protected function assertNoProblems(array $problems, string $message): void
    {
        $this->assertionCount++;

        if ($problems !== []) {
            throw new AssertionFailed($message . ":\n        - " . \implode("\n        - ", $problems));
        }
    }

    /**
     * Asserts that the callback throws an exception of the given class.
     *
     * @param class-string<\Throwable> $className
     */
    final protected function assertThrows(string $className, \Closure $callback, string $message = ''): void
    {
        $this->assertionCount++;
        $prefix = $message !== '' ? $message . ': ' : '';

        try {
            $callback();
        } catch (\Throwable $e) {
            if ($e instanceof $className) {
                return;
            }

            throw new AssertionFailed(\sprintf(
                "%sexpected an exception of the class %s\n        but got %s: %s",
                $prefix,
                $className,
                $e::class,
                $e->getMessage(),
            ), previous: $e);
        }

        throw new AssertionFailed("{$prefix}expected an exception of the class {$className}, but none was thrown");
    }

    private static function export(mixed $value): string
    {
        if (\is_string($value)) {
            $value = \json_encode(
                $value,
                \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE | \JSON_INVALID_UTF8_SUBSTITUTE
            );

            return \mb_strlen($value) > 600 ? \mb_substr($value, 0, 600) . '…' : $value;
        }

        return \var_export($value, true);
    }
}

final class AssertionFailed extends \Exception {}
