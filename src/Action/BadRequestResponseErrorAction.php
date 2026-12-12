<?php

namespace Pelso\OpenAPIValidatorBundle\Action;

use Pelso\OpenAPIValidatorBundle\Controller\BadRequestResponseController;
use Pelso\OpenAPIValidatorBundle\Exceptions\ValidationErrorException;
use Symfony\Component\HttpKernel\Event\ControllerEvent;

class BadRequestResponseErrorAction implements ErrorActionInterface
{
    /** @var callable $badRequestAction */
    private $badRequestAction;

    public function __construct(?callable $badRequestAction = null)
    {
        if (null === $badRequestAction) {
            $badRequestAction = [new BadRequestResponseController(), 'badRequestAction'];
        }

        $this->badRequestAction = $badRequestAction;
    }

    public function triggerAction(
        string $formattedErrorMessage,
        ValidationErrorException $exception,
        ControllerEvent $controllerEvent
    ): void {
        $controllerEvent->setController(function () use ($exception, $formattedErrorMessage) {
            return call_user_func_array(
                $this->badRequestAction,
                [$exception, $formattedErrorMessage]
            );
        });
    }
}
