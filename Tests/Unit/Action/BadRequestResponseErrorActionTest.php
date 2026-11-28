<?php

namespace Pelso\OpenAPIValidatorBundle\Tests\Unit\Action;

use Pelso\OpenAPIValidatorBundle\Action\BadRequestResponseErrorAction;
use Pelso\OpenAPIValidatorBundle\Action\ErrorActionInterface;
use Pelso\OpenAPIValidatorBundle\Exceptions\ValidationErrorException;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;

class BadRequestResponseErrorActionTest extends TestCase
{
    public function testImplementation(): void
    {
        $this->assertTrue(
            in_array(
                ErrorActionInterface::class,
                class_implements(new BadRequestResponseErrorAction())
            )
        );
    }

    public function testActionCall(): void
    {


        $errorController = new Class {
            private $called = false;

            public function badRequestAction(): void
            {
                $this->called = true;
            }

            public function methodCalled(): bool
            {
                return $this->called;
            }
        };

        $controller = function () {
        };

        $event = new ControllerEvent(
            $this->createMock(HttpKernelInterface::class),
            $controller,
            Request::create('/example', 'POST'),
            HttpKernelInterface::MAIN_REQUEST
        );

        (new BadRequestResponseErrorAction([$errorController, 'badRequestAction']))->triggerAction(
            '',
            new ValidationErrorException(new \Exception()),
            $event
        );

        $controller();



        $this->assertTrue($errorController->methodCalled());
    }
}
