<?php

namespace Pelso\OpenAPIValidatorBundle\Action;

use Pelso\OpenAPIValidatorBundle\Exceptions\ValidationErrorException;
use Symfony\Component\HttpKernel\Event\ControllerEvent;

class ExceptionErrorAction implements ErrorActionInterface
{
    public function __construct()
    {
    }

    public function triggerAction(
        string $formattedErrorMessage,
        ValidationErrorException $exception,
        ControllerEvent $controllerEvent
    ): void {
        throw new ValidationErrorException(
            $exception->getPrevious() ?? $exception,
            $formattedErrorMessage
        );
    }
}
