<?php

namespace tests\unit;

use tests\Environment;
use tests\SqliteDatabase;
use tests\TestCase;
use wcf\data\package\Package;
use wcf\data\package\PackageCache;
use wcf\system\registry\RegistryHandler;

final class RegistryHandlerTest extends TestCase
{
    private const PACKAGE = 'com.woltlab.wcf';

    private SqliteDatabase $database;

    protected function setUp(): void
    {
        $this->database = Environment::setDatabase(
            "CREATE TABLE wcf1_registry (packageID INTEGER, field TEXT, fieldValue TEXT, UNIQUE (packageID, field));
            INSERT INTO wcf1_registry VALUES (1, 'foo', 'stored');"
        );
        Environment::replaceSingleton(PackageCache::class, [
            'packages' => [
                'packages' => [1 => new Package(null, ['packageID' => 1, 'package' => self::PACKAGE])],
                'packageIDs' => [self::PACKAGE => 1],
            ],
        ]);
        Environment::replaceSingleton(RegistryHandler::class);
    }

    protected function tearDown(): void
    {
        Environment::reset();
    }

    public function testLastChangeWins(): void
    {
        $registry = RegistryHandler::getInstance();

        $registry->delete(self::PACKAGE, 'foo');
        $registry->set(self::PACKAGE, 'foo', 'new');
        $registry->set(self::PACKAGE, 'bar', 'new');
        $registry->delete(self::PACKAGE, 'bar');
        $registry->shutdown();

        $this->assertSame(['foo' => 'new'], $this->getStoredValues());
    }

    public function testChangesAreVisibleImmediately(): void
    {
        $registry = RegistryHandler::getInstance();

        $registry->set(self::PACKAGE, 'foo', 'new');
        $this->assertSame('new', $registry->get(self::PACKAGE, 'foo'));

        $registry->delete(self::PACKAGE, 'foo');
        $this->assertSame(null, $registry->get(self::PACKAGE, 'foo'));
    }

    public function testNothingIsWrittenWithoutChanges(): void
    {
        $registry = RegistryHandler::getInstance();
        $this->assertSame('stored', $registry->get(self::PACKAGE, 'foo'));
        $registry->shutdown();

        $this->assertSame(0, $this->database->startedTransactions);
    }

    /**
     * @return array<string, string>
     */
    private function getStoredValues(): array
    {
        $statement = $this->database->prepare('SELECT field, fieldValue FROM wcf1_registry ORDER BY field');
        $statement->execute();

        return $statement->fetchMap('field', 'fieldValue');
    }
}
