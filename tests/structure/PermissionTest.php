<?php

namespace tests\structure;

use Psr\Http\Server\RequestHandlerInterface;
use tests\SourceCode;
use tests\TestCase;
use wcf\action\AbstractAction;
use wcf\action\IAction;
use wcf\data\AbstractDatabaseObjectAction;
use wcf\page\AbstractGridViewPage;
use wcf\page\AbstractListViewPage;
use wcf\page\AbstractPage;
use wcf\page\IPage;
use wcf\system\endpoint\IController;
use wcf\system\gridView\AbstractGridView;
use wcf\system\listView\AbstractListView;

/**
 * Every endpoint has to check the permissions on its own, there is no central protection
 * against a check that was forgotten.
 *
 * These tests look for the usual patterns in the source code. They detect that a check is
 * missing but not that it is wrong. Endpoints that work without one must be listed together
 * with the reason.
 */
final class PermissionTest extends TestCase
{
    private const CHECK = '~
        ->(?:checkPermissions|validatePermissions|getPermission)\(
        | new \s \\\\?(?:\w+\\\\)*(?:PermissionDenied|IllegalLink)Exception\(
        | ->(?:can[A-Z]|userCan|isAccessible|isVisible)\w*\(
    ~x';

    /**
     * These only evaluate the properties of the derived class or its grid or list view.
     */
    private const GENERIC_BASE_CLASSES = [
        AbstractAction::class,
        AbstractPage::class,
        AbstractGridViewPage::class,
        AbstractListViewPage::class,
    ];

    private const RPC_CONTROLLERS_WITHOUT_CHECK = [
        'interactions\GetBulkContextMenuOptions' => 'every interaction checks its availability',
        'interactions\GetContextMenuOptions' => 'every interaction checks its availability',
        'messages\GetMentionSuggestions' => 'usernames and names of groups that can be mentioned are public',
        'messages\ResetRemovalQuotes' => 'only affects the current session',
        'sessions\DeleteSession' => 'rejects the sessions of other users',
    ];

    private const REQUEST_HANDLERS_WITHOUT_CHECK = [
        'wcf\action\ApiAction' => 'forwards the request to the RPC controllers',
        'wcf\action\CronjobPerformAction' => 'only executes cronjobs that are due',
        'wcf\action\EmailValidationAction' => 'used by the registration',
        'wcf\action\UsernameValidationAction' => 'used by the registration',
    ];

    private const VALIDATE_METHODS_WITHOUT_CHECK = [
        'wcf\data\acl\option\ACLOptionAction::validateLoadAll' => 'restricted to the ACP',
        'wcf\data\acp\search\provider\ACPSearchProviderAction::validateGetSearchResultList'
            => 'checked by the search providers',
        'wcf\data\article\ArticleAction::validateMarkAllAsRead' => 'only affects the current user',
        'wcf\data\bbcode\MessagePreviewAction::validateGetMessagePreview' => 'processes the submitted message only',
        'wcf\data\clipboard\item\ClipboardItemAction::validateUnmarkAll' => 'only affects the current user',
        'wcf\data\cronjob\CronjobAction::validateExecuteCronjobs' => 'only executes cronjobs that are due',
        'wcf\data\moderation\queue\ModerationQueueAction::validateMarkAllAsRead' => 'only affects the current user',
        'wcf\data\notice\NoticeAction::validateDismiss' => 'only affects the current user',
        'wcf\data\page\PageAction::validateGetSearchResultList' => 'checked by the page handlers',
        'wcf\data\page\PageAction::validateSearch' => 'names of pages are public',
        'wcf\data\session\SessionAction::validateKeepAlive' => 'only affects the current session',
        'wcf\data\session\SessionAction::validatePoll' => 'only affects the current session',
        'wcf\data\style\StyleAction::validateGetStyleChooser' => 'only contains the available styles',
        'wcf\data\user\UserAction::validateGetSearchResultList' => 'usernames are public',
        'wcf\data\user\UserAction::validateSaveUserConsent' => 'only affects the current user',
        'wcf\data\user\UserAction::validateUnmarkAll' => 'only affects the current user',
        'wcf\data\user\UserBirthdayAction::validateGetGroupedUserList' => 'checks the visibility per user',
        'wcf\data\user\UserProfileAction::validateGetMessagePreview' => 'processes the submitted message only',
        'wcf\data\user\UserRegistrationAction::validateValidateEmailAddress' => 'used by the registration',
        'wcf\data\user\UserRegistrationAction::validateValidateUsername' => 'used by the registration',
        'wcf\data\user\activity\event\UserActivityEventAction::validateSwitchContext'
            => 'only affects the current user',
        'wcf\data\user\notification\UserNotificationAction::validateGetNotificationData'
            => 'only contains the notifications of the current user',
        'wcf\data\user\notification\UserNotificationAction::validateMarkAllAsConfirmed'
            => 'only affects the current user',
    ];

    private const ACP_CONTROLLERS_WITHOUT_CHECK = [
        'wcf\acp\action\AJAXFileDeleteAction' => 'restricted to the uploads of the current session',
        'wcf\acp\action\AJAXFileUploadAction' => 'restricted to the uploads of the current session',
        'wcf\acp\action\FullLogoutAction' => 'only affects the current user',
        'wcf\acp\action\LogoutAction' => 'only affects the current user',
        'wcf\acp\page\LabelGroupListPage' => 'checked by `LabelGroupGridView::isAccessible()`',
        'wcf\acp\page\MediaPage' => 'checked by the page it redirects to',
    ];

    public function testRpcControllers(): void
    {
        $problems = [];
        foreach (SourceCode::getImplementations(IController::class, 'system/endpoint/controller') as $name => $class) {
            if (!$this->hasCheck($class)) {
                $problems[] = \substr($name, \strlen('wcf\system\endpoint\controller\core\\'));
            }
        }

        $this->assertOnlyKnownProblems($problems, self::RPC_CONTROLLERS_WITHOUT_CHECK);
    }

    public function testRequestHandlers(): void
    {
        $problems = [];
        foreach (['action', 'acp/action'] as $directory) {
            foreach (SourceCode::getImplementations(RequestHandlerInterface::class, $directory) as $name => $class) {
                if (!$this->hasCheck($class)) {
                    $problems[] = $name;
                }
            }
        }

        $this->assertOnlyKnownProblems($problems, self::REQUEST_HANDLERS_WITHOUT_CHECK);
    }

    /**
     * Methods without a matching `validate` method cannot be called by the client.
     */
    public function testDatabaseObjectActions(): void
    {
        $problems = [];
        foreach (SourceCode::getImplementations(AbstractDatabaseObjectAction::class) as $class) {
            foreach ($class->getMethods(\ReflectionMethod::IS_PUBLIC) as $method) {
                $className = $method->getDeclaringClass()->getName();
                if (
                    $className === AbstractDatabaseObjectAction::class
                    || !\str_starts_with($method->getName(), 'validate')
                    || !$class->hasMethod(\substr($method->getName(), \strlen('validate')))
                ) {
                    continue;
                }

                // Includes methods that are forwarded to another method.
                $source = SourceCode::getMethodSource($method);
                if (
                    !\preg_match(self::CHECK, $source)
                    && !\preg_match('~(?:->|parent::)(?:assert|validate|is)[A-Z]\w*\(|WCF::getUser\(\)~', $source)
                ) {
                    $problems[$className . '::' . $method->getName()] = $className . '::' . $method->getName();
                }
            }
        }

        $this->assertOnlyKnownProblems($problems, self::VALIDATE_METHODS_WITHOUT_CHECK);
    }

    public function testAcpControllers(): void
    {
        $problems = [];
        foreach (['acp/action', 'acp/form', 'acp/page'] as $directory) {
            foreach ([IAction::class, IPage::class] as $type) {
                foreach (SourceCode::getImplementations($type, $directory) as $name => $class) {
                    $neededPermissions = $class->getDefaultProperties()['neededPermissions'] ?? [];
                    if ($neededPermissions === [] && !$this->hasCheck($class)) {
                        $problems[] = $name;
                    }
                }
            }
        }

        $this->assertOnlyKnownProblems($problems, self::ACP_CONTROLLERS_WITHOUT_CHECK);
    }

    /**
     * The views can be requested by their class name and are accessible by default.
     */
    public function testViews(): void
    {
        $problems = [];
        foreach ([AbstractGridView::class, AbstractListView::class] as $type) {
            foreach (SourceCode::getImplementations($type) as $name => $class) {
                if ($class->getMethod('isAccessible')->getDeclaringClass()->isAbstract()) {
                    $problems[] = $name;
                }
            }
        }

        $this->assertOnlyKnownProblems($problems, []);
    }

    private function hasCheck(\ReflectionClass $class): bool
    {
        do {
            if (\preg_match(self::CHECK, SourceCode::getFileSource($class->getFileName()))) {
                return true;
            }

            $class = $class->getParentClass();
        } while ($class && !\in_array($class->getName(), self::GENERIC_BASE_CLASSES, true));

        return false;
    }

    /**
     * @param string[] $problems
     * @param array<string, string> $known
     */
    private function assertOnlyKnownProblems(array $problems, array $known): void
    {
        $this->assertNoProblems(\array_diff($problems, \array_keys($known)), 'There is no permission check');
        $this->assertNoProblems(
            \array_diff(\array_keys($known), $problems),
            'No longer required in the list of endpoints without a check'
        );
    }
}
