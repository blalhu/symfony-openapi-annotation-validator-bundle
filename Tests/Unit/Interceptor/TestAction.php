<?php

namespace Pelso\OpenAPIValidatorBundle\Tests\Unit\Interceptor;

use Pelso\OpenAPIValidatorBundle\Action\ErrorActionInterface;
use Pelso\OpenAPIValidatorBundle\Exceptions\ValidationErrorException;
use Symfony\Component\HttpKernel\Event\ControllerEvent;

class TestAction implements ErrorActionInterface
{
    /** @var string $serviceName */
    private $serviceName;

    /** @var array $calledServiceNames */
    private $calledServiceNames;

    public function __construct(
        string $serviceName,
        array &$calledServiceNames
    ) {
        $this->serviceName = $serviceName;
        $this->calledServiceNames =& $calledServiceNames;
    }

    public function triggerAction(
        string $formattedErrorMessage,
        ValidationErrorException $exception,
        ControllerEvent $controllerEvent
    ): void {
        $this->calledServiceNames[] = $this->serviceName;
    }
}
