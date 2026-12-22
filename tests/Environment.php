<?php

namespace tests;

use wcf\data\application\Application;
use wcf\data\language\Language;
use wcf\data\user\User;
use wcf\system\application\ApplicationHandler;
use wcf\system\cache\eager\data\LanguageCacheData;
use wcf\system\event\EventHandler;
use wcf\system\language\LanguageFactory;
use wcf\system\session\SessionHandler;
use wcf\system\SingletonFactory;
use wcf\system\WCF;

/**
 * Provides replacements for the objects that depend on the database.
 */
final class Environment
{
    public const DOMAIN_NAME = 'www.example.com';

    /**
     * Restores the default: a guest on `https://www.example.com/` without any event listeners.
     */
    public static function reset(): void
    {
        self::setStatic(SingletonFactory::class, '__singletonObjects', []);
        self::setStatic(WCF::class, 'dbObj', null);

        self::replaceSingleton(EventHandler::class);
        self::replaceSingleton(ApplicationHandler::class, [
            'cache' => [
                'abbreviation' => ['wcf' => 1],
                'application' => [
                    1 => new Application(null, [
                        'packageID' => 1,
                        'domainName' => self::DOMAIN_NAME,
                        'domainPath' => '/',
                        'cookieDomain' => self::DOMAIN_NAME,
                    ]),
                ],
                'rootApplication' => null,
                'sortedPaths' => [],
            ],
        ]);

        self::setLanguage('en', 'en_US');
        self::setUser(['userID' => null, 'timezone' => 'UTC']);
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function setUser(array $data): void
    {
        self::setStatic(WCF::class, 'sessionObj', self::create(SessionHandler::class, [
            'sessionID' => \str_repeat('0', 40),
            'user' => new User(null, $data),
            'variables' => ['frontend' => [], 'acp' => []],
        ]));
    }

    /**
     * The language does not contain any phrases, the name of a phrase is returned instead.
     */
    public static function setLanguage(string $languageCode, string $locale): void
    {
        $language = new Language(null, [
            'languageID' => 1,
            'languageCode' => $languageCode,
            'locale' => $locale,
        ]);

        self::setStatic(WCF::class, 'languageObj', $language);
        self::replaceSingleton(LanguageFactory::class, [
            'cache' => new LanguageCacheData([$languageCode => 1], [], [1 => $language], 1, [], [], false),
        ]);
    }

    /**
     * Creates an in-memory database using the given table definitions.
     */
    public static function setDatabase(string $schema): SqliteDatabase
    {
        $database = new SqliteDatabase($schema);
        self::setStatic(WCF::class, 'dbObj', $database);

        return $database;
    }

    /**
     * Replaces a singleton with an object whose `init()` method was not executed.
     *
     * @template T of SingletonFactory
     * @param class-string<T> $className
     * @param array<string, mixed> $properties
     * @return T
     */
    public static function replaceSingleton(string $className, array $properties = []): SingletonFactory
    {
        $object = self::create($className, $properties);

        $singletons = (new \ReflectionProperty(SingletonFactory::class, '__singletonObjects'))->getValue();
        $singletons[$className] = $object;
        self::setStatic(SingletonFactory::class, '__singletonObjects', $singletons);

        return $object;
    }

    /**
     * Creates an object without executing its constructor.
     *
     * @template T of object
     * @param class-string<T> $className
     * @param array<string, mixed> $properties
     * @return T
     */
    public static function create(string $className, array $properties = []): object
    {
        $object = (new \ReflectionClass($className))->newInstanceWithoutConstructor();
        foreach ($properties as $name => $value) {
            (new \ReflectionProperty($className, $name))->setValue($object, $value);
        }

        return $object;
    }

    /**
     * @param class-string $className
     */
    public static function setStatic(string $className, string $property, mixed $value): void
    {
        (new \ReflectionProperty($className, $property))->setValue(null, $value);
    }
}
