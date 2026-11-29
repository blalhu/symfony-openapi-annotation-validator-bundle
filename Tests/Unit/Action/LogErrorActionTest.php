<?php

namespace Pelso\OpenAPIValidatorBundle\Tests\Unit\Action;

use Pelso\OpenAPIValidatorBundle\Action\ErrorActionInterface;
use Pelso\OpenAPIValidatorBundle\Action\LogErrorAction;
use Pelso\OpenAPIValidatorBundle\Exceptions\ValidationErrorException;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;

class LogErrorActionTest extends TestCase
{
    public function testImplementation(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $this->assertTrue(
            in_array(
                ErrorActionInterface::class,
                class_implements(new LogErrorAction($logger))
            )
        );

        $event = new ControllerEvent(
            $this->createMock(HttpKernelInterface::class),
            function () {
            },
            Request::create('/example', 'POST'),
            HttpKernelInterface::MAIN_REQUEST
        );
        (new LogErrorAction($logger))->triggerAction(
            '',
            new ValidationErrorException(new \Exception()),
            $event
        );
    }
}
