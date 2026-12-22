<?php

namespace tests\structure;

use FastRoute\ConfigureRoutes;
use FastRoute\Dispatcher\Result\Matched;
use tests\Environment;
use tests\SourceCode;
use tests\TestCase;
use wcf\event\endpoint\ControllerCollecting;
use wcf\system\endpoint\IController;
use wcf\system\endpoint\RequestType;
use wcf\system\event\EventHandler;

use function FastRoute\simpleDispatcher;

final class EndpointTest extends TestCase
{
    protected function tearDown(): void
    {
        Environment::reset();
    }

    public function testEveryControllerIsRegisteredOnce(): void
    {
        $registered = \array_map(static fn(IController $controller) => $controller::class, $this->getControllers());
        $existing = \array_keys(SourceCode::getImplementations(IController::class, 'system/endpoint/controller'));

        $this->assertNoProblems(
            \array_diff($existing, $registered),
            'Controllers that are not registered in `lib/bootstrap/com.woltlab.wcf.php`'
        );
        $this->assertNoProblems(
            \array_diff_key($registered, \array_unique($registered)),
            'Controllers that are registered more than once'
        );
    }

    /**
     * The routes are collected in the same way in `ApiAction`.
     */
    public function testEveryRouteLeadsToItsController(): void
    {
        $routes = [];

        // Throws an exception if a route is defined twice or is shadowed by another one.
        $dispatcher = simpleDispatcher(function (ConfigureRoutes $r) use (&$routes): void {
            foreach ($this->getControllers() as $controller) {
                $attributes = (new \ReflectionClass($controller))
                    ->getAttributes(RequestType::class, \ReflectionAttribute::IS_INSTANCEOF);
                $this->assertSame(1, \count($attributes), 'Number of request types of ' . $controller::class);

                $requestType = $attributes[0]->newInstance();
                $r->addRoute($requestType->method->toString(), $requestType->uri, $controller);
                $routes[] = [$requestType->method->toString(), $requestType->uri, $controller];
            }
        });

        foreach ($routes as [$method, $uri, $controller]) {
            $example = \preg_replace(
                ['~\{\w+:\[a-f0-9\]\{40\}\}~', '~\{\w+(?::\\\\d\+)?\}~'],
                [\str_repeat('a', 40), '1'],
                $uri
            );
            $result = $dispatcher->dispatch($method, $example);
            $this->assertTrue($result instanceof Matched && $result->handler === $controller, "{$method} {$uri}");
        }
    }

    /**
     * @return IController[]
     */
    private function getControllers(): array
    {
        $bootstrap = require WCF_DIR . 'lib/bootstrap/com.woltlab.wcf.php';
        (new \ReflectionMethod($bootstrap, 'initEndpoints'))->invoke($bootstrap);

        $event = new ControllerCollecting();
        EventHandler::getInstance()->fire($event);

        return $event->getControllers();
    }
}
