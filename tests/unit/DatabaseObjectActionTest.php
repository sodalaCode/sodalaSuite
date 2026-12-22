<?php

namespace tests\unit;

use tests\Environment;
use tests\TestCase;
use wcf\data\AbstractDatabaseObjectAction;
use wcf\system\exception\PermissionDeniedException;
use wcf\system\exception\UserInputException;

final class DatabaseObjectActionTest extends TestCase
{
    protected function setUp(): void
    {
        Environment::setUser(['userID' => 1, 'timezone' => 'UTC']);
    }

    protected function tearDown(): void
    {
        Environment::reset();
    }

    /**
     * The generic validation does not check the data, it must not be sufficient for a request.
     */
    public function testUnvalidatedDataIsRejected(): void
    {
        foreach (['create', 'update'] as $actionName) {
            $this->assertThrows(
                PermissionDeniedException::class,
                static fn() => (new class ([], $actionName) extends AbstractDatabaseObjectAction {
                    protected $className = 'wcf\data\label\LabelEditor';
                    protected $permissionsCreate = [];
                    protected $permissionsUpdate = [];
                })->validateAction()
            );
        }
    }

    public function testValidatedDataIsAccepted(): void
    {
        $this->createAction(['data' => ['label' => 'foo']])->validateAction();

        $this->assertThrows(
            UserInputException::class,
            fn() => $this->createAction(['counters' => ['label' => 1]])->validateAction()
        );
        $this->assertThrows(
            UserInputException::class,
            fn() => $this->createAction(['data' => ['label = 1, foo' => 1]])->validateAction()
        );
    }

    /**
     * @param array<string, mixed> $parameters
     */
    private function createAction(array $parameters): AbstractDatabaseObjectAction
    {
        return new class ([], 'create', $parameters) extends AbstractDatabaseObjectAction {
            protected $className = 'wcf\data\label\LabelEditor';

            #[\Override]
            public function validateCreate() {}
        };
    }
}
