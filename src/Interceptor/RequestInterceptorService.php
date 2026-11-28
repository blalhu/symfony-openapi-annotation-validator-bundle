<?php

namespace Pelso\OpenAPIValidatorBundle\Interceptor;

use Pelso\OpenAPIValidatorBundle\Action\ErrorActionInterface;
use Pelso\OpenAPIValidatorBundle\Annotation\ValidatorAnnotationInterface;
use Pelso\OpenAPIValidatorBundle\Collection\OpenAPIProviderCollectionInterface;
use Pelso\OpenAPIValidatorBundle\Exceptions\NonExistingErrorActionException;
use Pelso\OpenAPIValidatorBundle\Exceptions\NonExistingValidatorProfileException;
use Pelso\OpenAPIValidatorBundle\Exceptions\UndeterminableValidatorException;
use Pelso\OpenAPIValidatorBundle\Exceptions\ValidationErrorException;
use Pelso\OpenAPIValidatorBundle\Formatter\ValidationErrorExceptionMessageFormatterInterface;
use Pelso\OpenAPIValidatorBundle\Resolver\ControllerEventResolver;
use Pelso\OpenAPIValidatorBundle\Validator\RequestValidatorInterface;
use Symfony\Component\HttpKernel\Event\ControllerEvent;

class RequestInterceptorService implements RequestInterceptorInterface
{
    /** @var RequestValidatorInterface */
    private $requestValidator;

    /** @var OpenAPIProviderCollectionInterface */
    private $providerCollection;

    /** @var ControllerEventResolver */
    private $controllerEventResolver;

    /** @var ValidationErrorExceptionMessageFormatterInterface[] */
    private $errorMessageFormatterServices;

    /** @var ErrorActionInterface[] */
    private $errorActionServices = [];

    /**
     * @param RequestValidatorInterface $requestValidator
     * @param OpenAPIProviderCollectionInterface $providerCollection
     * @param ControllerEventResolver $controllerEventResolver
     * @param ValidationErrorExceptionMessageFormatterInterface[] $errorMessageFormatterServices
     * @param ErrorActionInterface[] $errorActionServices
     */
    public function __construct(
        RequestValidatorInterface $requestValidator,
        OpenAPIProviderCollectionInterface $providerCollection,
        ControllerEventResolver $controllerEventResolver,
        array $errorMessageFormatterServices,
        array $errorActionServices
    ) {
        $this->requestValidator = $requestValidator;
        $this->providerCollection = $providerCollection;
        $this->controllerEventResolver = $controllerEventResolver;
        $this->errorMessageFormatterServices = $errorMessageFormatterServices;
        $this->errorActionServices = $errorActionServices;
    }

    /**
     * @throws \ReflectionException
     * @throws NonExistingErrorActionException
     * @throws NonExistingValidatorProfileException
     */
    public function onKernelController(ControllerEvent $ControllerEvent)
    {
        if (!$ControllerEvent->isMainRequest()
            || !is_array($ControllerEvent->getController())
        ) {
            return;
        }

        try {
            /** @var ValidatorAnnotationInterface|null $annotation */
            $annotation = $this->controllerEventResolver
                ->resolveAsValidator($ControllerEvent);
        } catch (UndeterminableValidatorException $exception) {
            return;
        }

        try {
            $this->requestValidator->validate(
                $ControllerEvent->getRequest(),
                $this->providerCollection->get($annotation->getProviderName())
            );

            return;
        } catch (ValidationErrorException $exception) {
            foreach ($annotation->getErrorActions() as $errorActionServiceId) {
                if (!array_key_exists($errorActionServiceId, $this->errorActionServices)) {
                    throw new NonExistingErrorActionException();
                }
                $this->errorActionServices[$errorActionServiceId]->triggerAction(
                    $this->errorMessageFormatterServices[$annotation->getErrorMessageFormatter()]->format($exception),
                    $exception,
                    $ControllerEvent
                );
            }
        }
    }
}
