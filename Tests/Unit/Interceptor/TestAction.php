<?php

namespace Pelso\OpenAPIValidatorBundle\Tests\Unit\Interceptor;

use Pelso\OpenAPIValidatorBundle\Action\ErrorActionInterface;
use Pelso\OpenAPIValidatorBundle\Exceptions\ValidationErrorException;
use Symfony\Component\HttpKernel\Event\ControllerEvent;

class TestAction implements ErrorActionInterface
{
    /** @var string $serviceName */
    private $serviceName;

    /** @var array $calls */
    private $calls;

    public function __construct(
        string $serviceName,
        array &$calls
    ) {
        $this->serviceName = $serviceName;
        $this->calls =& $calls;
    }

    public function triggerAction(
        string $formattedErrorMessage,
        ValidationErrorException $exception,
        ControllerEvent $controllerEvent
    ): void {
        $this->calls[] = [
            'service' => $this->serviceName,
            'exception' => $exception,
            'event' => $controllerEvent,
        ];
    }
}
