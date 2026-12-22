<?php

namespace tests;

use wcf\system\database\Database;

/**
 * In-memory database for code whose queries do not depend on the MySQL dialect.
 */
final class SqliteDatabase extends Database
{
    public int $startedTransactions = 0;

    public function __construct(string $schema)
    {
        parent::__construct('', '', '', '', 0);

        $this->pdo->exec($schema);
    }

    #[\Override]
    public function connect(): void
    {
        $this->pdo = new \PDO('sqlite::memory:');
        $this->setAttributes();
    }

    #[\Override]
    public function beginTransaction()
    {
        $this->startedTransactions++;

        return parent::beginTransaction();
    }
}
