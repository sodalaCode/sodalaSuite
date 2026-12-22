<?php

namespace tests;

/**
 * Access to the classes of the suite for tests that check the source code itself.
 */
final class SourceCode
{
    /**
     * Returns the names of all classes, interfaces, traits and enums within a directory.
     *
     * @return list<class-string>
     */
    public static function getClassNames(string $directory = ''): array
    {
        $classNames = [];
        $files = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator(WCF_DIR . 'lib/' . $directory, \FilesystemIterator::SKIP_DOTS)
        );
        foreach ($files as $file) {
            $path = \substr(\str_replace('\\', '/', $file->getPathname()), \strlen(WCF_DIR . 'lib/'));
            if (\str_ends_with($path, '.class.php') && !\str_starts_with($path, 'system/api/')) {
                $classNames[] = 'wcf\\' . \str_replace('/', '\\', \substr($path, 0, -\strlen('.class.php')));
            }
        }
        \sort($classNames);

        return $classNames;
    }

    /**
     * Returns the classes within a directory that can be instantiated and extend or implement the given type.
     *
     * @template T of object
     * @param class-string<T> $type
     * @return array<class-string<T>, \ReflectionClass<T>>
     */
    public static function getImplementations(string $type, string $directory = ''): array
    {
        $classes = [];
        foreach (self::getClassNames($directory) as $className) {
            // `WCFSetup` is a separate application that defines conflicting constants.
            if ($className !== 'wcf\system\WCFSetup' && \is_subclass_of($className, $type)) {
                $class = new \ReflectionClass($className);
                if ($class->isInstantiable()) {
                    $classes[$className] = $class;
                }
            }
        }

        return $classes;
    }

    /**
     * Returns the source code of the file without any comments.
     */
    public static function getFileSource(string $filename): string
    {
        static $cache = [];

        return $cache[$filename] ??= \php_strip_whitespace($filename);
    }

    /**
     * Returns the source code of the method without any comments.
     */
    public static function getMethodSource(\ReflectionMethod $method): string
    {
        $lines = \array_slice(
            \file($method->getFileName()),
            $method->getStartLine() - 1,
            $method->getEndLine() - $method->getStartLine() + 1
        );

        $source = '';
        foreach (\PhpToken::tokenize('<?php class Foo {' . \implode('', $lines) . '}') as $token) {
            $source .= $token->is([\T_COMMENT, \T_DOC_COMMENT]) ? ' ' : $token->text;
        }

        return $source;
    }
}
