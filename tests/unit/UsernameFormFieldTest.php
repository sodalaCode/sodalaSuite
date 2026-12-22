<?php

namespace tests\unit;

use tests\Environment;
use tests\TestCase;
use wcf\system\form\builder\field\user\UsernameFormField;
use wcf\system\form\builder\FormDocument;
use wcf\util\UserUtil;

final class UsernameFormFieldTest extends TestCase
{
    protected function tearDown(): void
    {
        Environment::reset();
    }

    /**
     * Guests must not be able to use the name of a registered user. The additional
     * characters are significant for the database, but are not visible on the page.
     */
    public function testNameOfRegisteredUserIsNotAvailable(): void
    {
        Environment::setDatabase(
            "CREATE TABLE wcf1_user (userID INTEGER, username TEXT);
            CREATE TABLE wcf1_user_option_value (userID INTEGER);
            INSERT INTO wcf1_user VALUES (1, 'Alice');"
        );

        $this->assertSame([], $this->validate('Bob'));
        foreach (['Alice', ' Alice', "Alice\n", "\u{200B}Alice\u{A0}"] as $username) {
            $this->assertSame(['notUnique'], $this->validate($username), \json_encode($username));
        }
    }

    public function testTrailingNewlineIsInvalid(): void
    {
        $this->assertTrue(UserUtil::isValidUsername('Alice'));
        $this->assertFalse(UserUtil::isValidUsername("Alice\n"));
    }

    /**
     * @return string[]
     */
    private function validate(string $username): array
    {
        $field = UsernameFormField::create();
        $document = FormDocument::create('test');
        $document->appendChild($field);
        $document->requestData(['username' => $username]);
        $field->readValue();
        $field->validate();

        return \array_map(static fn($error) => $error->getType(), $field->getValidationErrors());
    }
}
