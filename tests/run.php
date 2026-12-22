<?php

/**
 * Runs the tests that require neither a database nor a web server.
 *
 * Usage: php tests/run.php [filter]
 *
 * The optional filter is a part of the name of a test, for example `UrlTest` or
 * `UrlTest::testHostnameMatcher`.
 */

namespace tests;

if (\PHP_SAPI !== 'cli') {
    exit(1);
}

require __DIR__ . '/bootstrap.php';

$filter = $argv[1] ?? '';
$isGitHub = \getenv('GITHUB_ACTIONS') === 'true';
$passed = $assertions = 0;
$failures = [];
$running = null;

// PHP already reports the reason of a fatal error, but not the test.
\register_shutdown_function(static function () use (&$running): void {
    if ($running !== null) {
        echo "\nAborted while running {$running}\n";
    }
});

foreach (\glob(__DIR__ . '/*/*Test.php') as $file) {
    $className = 'tests\\' . \basename(\dirname($file)) . '\\' . \basename($file, '.php');
    foreach ((new \ReflectionClass($className))->getMethods(\ReflectionMethod::IS_PUBLIC) as $method) {
        $name = \basename($file, '.php') . '::' . $method->getName();
        if (!\str_starts_with($method->getName(), 'test') || !\str_contains($name, $filter)) {
            continue;
        }

        $running = $name;
        $start = \hrtime(true);

        try {
            $assertions += (new $className())->run($method->getName());
            $passed++;
            $duration = (int)((\hrtime(true) - $start) / 1_000_000);
            echo "ok    {$name}", ($duration >= 500 ? " ({$duration} ms)" : ''), "\n";
        } catch (\Throwable $e) {
            $failures[] = $name;
            $message = $e instanceof AssertionFailed ? $e->getMessage() : $e::class . ': ' . $e->getMessage();
            echo "FAIL  {$name}\n        {$message}\n";
            if (!($e instanceof AssertionFailed)) {
                echo '        ', $e->getFile(), ':', $e->getLine(), "\n";
            }

            if ($isGitHub) {
                \printf(
                    "::error file=tests/%s/%s,line=%d,title=%s::%s\n",
                    \basename(\dirname($file)),
                    \basename($file),
                    $method->getStartLine(),
                    \str_replace(':', '%3A', $name),
                    \str_replace(['%', "\r", "\n"], ['%25', '%0D', '%0A'], $message),
                );
            }
        }
    }
}

$running = null;
\printf("\nPHP %s: %d passed, %d failed, %d assertions\n", \PHP_VERSION, $passed, \count($failures), $assertions);

// A filter that matches nothing must not look like a successful run.
exit($failures === [] && $passed > 0 ? 0 : 1);
