<?php

namespace Pelso\OpenAPIValidatorBundle\Tests\Unit\Resolver;

use Pelso\OpenAPIValidatorBundle\Annotation\DefaultValidator;
use Pelso\OpenAPIValidatorBundle\Annotation\Validator;
use Pelso\OpenAPIValidatorBundle\Annotation\ValidatorAnnotationInterface;
use Pelso\OpenAPIValidatorBundle\Annotation\ValidatorProfile;
use Pelso\OpenAPIValidatorBundle\Exceptions\NonExistingValidatorProfileException;
use Pelso\OpenAPIValidatorBundle\Exceptions\UndeterminableValidatorException;
use Pelso\OpenAPIValidatorBundle\Resolver\ControllerEventResolver;
use Pelso\OpenAPIValidatorBundle\Resolver\ValidatorProfileResolver;
use Pelso\OpenAPIValidatorBundle\Tests\Unit\Interceptor\ClassAndMethodAnnotationController;
use Pelso\OpenAPIValidatorBundle\Tests\Unit\Interceptor\ClassAnnotationController;
use Pelso\OpenAPIValidatorBundle\Tests\Unit\Interceptor\DefaultAnnotationController;
use Pelso\OpenAPIValidatorBundle\Tests\Unit\Interceptor\MethodAnnotationController;
use Pelso\OpenAPIValidatorBundle\Tests\Unit\Interceptor\NoAnnotationController;
use Pelso\OpenAPIValidatorBundle\Tests\Unit\Interceptor\NonExistingAnnotationController;
use Pelso\OpenAPIValidatorBundle\Tests\Unit\Interceptor\ProfileAnnotationController;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Respect\Validation\Rules\Control;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;

class ControllerEventResolverTest extends TestCase
{
    /** @var ValidatorProfileResolver $validatorProfileResolver */
    private $validatorProfileResolver;

    /** @var array $validatorAnnotationClasses */
    private $validatorAnnotationClasses;

    public function setUp(): void
    {
        parent::setUp();

        $this->validatorProfileResolver = $this
            ->createStub(ValidatorProfileResolver::class);
        $this->validatorAnnotationClasses = [
            DefaultValidator::class,
            Validator::class,
            ValidatorProfile::class,
        ];
    }

    /**
     * @param AbstractController $controller
     * @param string $actionName
     * @param string $validatorClass
     * @param string $providerName
     * @param array $errorActions
     *
     * @return void
     *
     * @throws NonExistingValidatorProfileException
     * @throws UndeterminableValidatorException
     * @throws \ReflectionException
     */
    #[DataProvider('annotationDataProvider')]
    public function testAnnotation(
        AbstractController $controller,
        string $actionName,
        string $validatorClass,
        string $providerName,
        array $errorActions
    ): void {
        $resolver = new ControllerEventResolver(
            $this->validatorProfileResolver,
            $this->validatorAnnotationClasses
        );
        $validator = $resolver->resolveAsValidator(
            $this->getControllerEventMock(
                $controller,
                $actionName
            )
        );

        $this->assertEquals($validatorClass, get_class($validator));
        $this->assertEquals($providerName, $validator->getProviderName());
        $this->assertEquals($errorActions, $validator->getErrorActions());
    }

    public function testNonRegisteredAnnotation(): void
    {
        $resolver = new ControllerEventResolver(
            $this->validatorProfileResolver,
            $this->validatorAnnotationClasses
        );
        $this->expectException(UndeterminableValidatorException::class);
        $resolver->resolveAsValidator(
            $this->getControllerEventMock(
                new NonExistingAnnotationController(),
                'defaultAction'
            )
        );
    }

    public static function annotationDataProvider(): array
    {
        return [
            'classValidator' => [
                new ClassAnnotationController(),
                'defaultAction',
                Validator::class,
                'class',
                ['@pelso.openapi_validator_bundle.error_action.log']
            ],
            'methodValidator' => [
                new MethodAnnotationController(),
                'defaultAction',
                Validator::class,
                'method',
                ['@pelso.openapi_validator_bundle.error_action.log']
            ],
            'classAndMethodValidator' => [
                new ClassAndMethodAnnotationController(),
                'defaultAction',
                Validator::class,
                'method',
                ['@pelso.openapi_validator_bundle.error_action.log']
            ],
            'defaultValidator' => [
                new DefaultAnnotationController(),
                'defaultAction',
                DefaultValidator::class,
                'default',
                [
                    '@pelso.openapi_validator_bundle.error_action.bad_request_response',
                    '@pelso.openapi_validator_bundle.error_action.log',
                ]
            ],
        ];
    }

    public function testValidatorProfile(): void
    {
        $validatorProfileResolver = new ValidatorProfileResolver([
            'profiles' => [[
                'profile_name' => 'v_profile_name',
                'provider_name' => 'provider1',
                'error_message_formatter' => '',
                'error_actions' => [
                    '@action1',
                    '@action2',
                ],
            ]]
        ]);
        $resolver = new ControllerEventResolver(
            $validatorProfileResolver,
            $this->validatorAnnotationClasses
        );
        $validator = $resolver->resolveAsValidator(
            $this->getControllerEventMock(
                new ProfileAnnotationController(),
                'profileAnnotationAction'
            )
        );

        $this->assertEquals(Validator::class, get_class($validator));
        $this->assertEquals('provider1', $validator->getProviderName());
        $this->assertEquals(['@action1', '@action2'], $validator->getErrorActions());
    }

    private function getControllerEventMock(
        AbstractController $controller,
        string $actionName
    ): ControllerEvent {
        return new ControllerEvent(
            $this->createStub(HttpKernelInterface::class),
            [$controller, $actionName],
            Request::create('/example', 'POST'),
            HttpKernelInterface::MAIN_REQUEST
        );
    }

    public function testNoAnnotation(): void
    {
        $resolver = new ControllerEventResolver(
            $this->validatorProfileResolver,
            $this->validatorAnnotationClasses
        );

        $this->expectException(UndeterminableValidatorException::class);

        $resolver->resolveAsValidator(
            $this->getControllerEventMock(
                new NoAnnotationController(),
                'defaultAction'
            )
        );
    }

    public function testNoController(): void
    {
        $resolver = new ControllerEventResolver(
            $this->validatorProfileResolver,
            $this->validatorAnnotationClasses
        );

        $this->expectException(UndeterminableValidatorException::class);

        $resolver->resolveAsValidator(
            new ControllerEvent(
                $this->createStub(HttpKernelInterface::class),
                static function (): void {
                },
                Request::create('/example', 'POST'),
                HttpKernelInterface::MAIN_REQUEST
            )
        );
    }
}
