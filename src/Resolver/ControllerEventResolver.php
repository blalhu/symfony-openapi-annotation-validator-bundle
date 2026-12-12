<?php

namespace Pelso\OpenAPIValidatorBundle\Resolver;

use Pelso\OpenAPIValidatorBundle\Annotation\ValidatorAnnotationInterface;
use Pelso\OpenAPIValidatorBundle\Annotation\ValidatorProfile;
use Pelso\OpenAPIValidatorBundle\Exceptions\NonExistingValidatorProfileException;
use Pelso\OpenAPIValidatorBundle\Exceptions\UndeterminableValidatorException;
use Symfony\Component\HttpKernel\Event\ControllerEvent;

class ControllerEventResolver
{
    /** @var ValidatorProfileResolver */
    private ValidatorProfileResolver $validatorProfileResolver;

    /** @var array<class-string<ValidatorAnnotationInterface|ValidatorProfile>> */
    private array $validatorAnnotationClasses;

    /** @param array<class-string<ValidatorAnnotationInterface|ValidatorProfile>> $validatorAnnotationClasses */
    public function __construct(
        ValidatorProfileResolver $validatorProfileResolver,
        array $validatorAnnotationClasses
    ) {
        $this->validatorProfileResolver = $validatorProfileResolver;
        $this->validatorAnnotationClasses = $validatorAnnotationClasses;
    }


    /**
     * @throws \ReflectionException
     * @throws NonExistingValidatorProfileException
     * @throws UndeterminableValidatorException
     */
    public function resolveAsValidator(
        ControllerEvent $event
    ): ValidatorAnnotationInterface {
        $controller = $event->getController();
        if (is_array($controller) === false || is_object($controller[0]) === false) {
            throw new UndeterminableValidatorException();
        }

        /** @var string $actionName */
        [$controllerObject, $actionName] = $controller;
        $reflectionClass = new \ReflectionClass($controllerObject);
        $reflectionMethod = new \ReflectionMethod($controllerObject, $actionName);

        $annotation = null;
        foreach ($this->validatorAnnotationClasses as $annotationClass) {
            $annotation = ($reflectionMethod->getAttributes($annotationClass)[0] ?? null)?->newInstance();
            if ($annotation !== null) {
                break;
            }
            $annotation = ($reflectionClass->getAttributes($annotationClass)[0] ?? null)?->newInstance();
            if ($annotation !== null) {
                break;
            }
        }

        if ($annotation instanceof ValidatorProfile) {
            $annotation = $this->validatorProfileResolver
                ->resolveAsValidator($annotation);
        }

        if ($annotation === null) {
            throw new UndeterminableValidatorException();
        }

        return $annotation;
    }
}
