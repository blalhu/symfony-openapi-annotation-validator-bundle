<?php

namespace Pelso\OpenAPIValidatorBundle\Tests\Unit\Interceptor;

use Pelso\OpenAPIValidatorBundle\Action\BadRequestResponseErrorAction;
use Pelso\OpenAPIValidatorBundle\Action\ErrorActionInterface;
use Pelso\OpenAPIValidatorBundle\Action\ExceptionErrorAction;
use Pelso\OpenAPIValidatorBundle\Action\HeaderNoticeErrorAction;
use Pelso\OpenAPIValidatorBundle\Action\LogErrorAction;
use Pelso\OpenAPIValidatorBundle\Annotation\DefaultValidator;
use Pelso\OpenAPIValidatorBundle\Annotation\Validator;
use Pelso\OpenAPIValidatorBundle\Annotation\ValidatorAnnotationInterface;
use Pelso\OpenAPIValidatorBundle\Annotation\ValidatorProfile;
use Pelso\OpenAPIValidatorBundle\Collection\OpenAPIProviderCollection;
use Pelso\OpenAPIValidatorBundle\Collection\OpenAPIProviderCollectionInterface;
use Pelso\OpenAPIValidatorBundle\DependencyInjection\BundleConfiguration;
use Pelso\OpenAPIValidatorBundle\Exceptions\NonExistingErrorActionException;
use Pelso\OpenAPIValidatorBundle\Exceptions\NonExistingValidatorProfileException;
use Pelso\OpenAPIValidatorBundle\Exceptions\UndeterminableValidatorException;
use Pelso\OpenAPIValidatorBundle\Exceptions\ValidationErrorException;
use Pelso\OpenAPIValidatorBundle\Formatter\ValidationErrorExceptionMessageFormatterInterface;
use Pelso\OpenAPIValidatorBundle\Interceptor\RequestInterceptorInterface;
use Pelso\OpenAPIValidatorBundle\Interceptor\RequestInterceptorService;
use Pelso\OpenAPIValidatorBundle\Provider\AbstractOpenAPIProvider;
use Pelso\OpenAPIValidatorBundle\Provider\OpenAPIProviderInterface;
use Pelso\OpenAPIValidatorBundle\Resolver\ControllerEventResolver;
use Pelso\OpenAPIValidatorBundle\Resolver\ValidatorProfileResolver;
use Pelso\OpenAPIValidatorBundle\Validator\RequestValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;

class RequestInterceptorServiceTest extends TestCase
{
    /** @var ControllerEventResolver */
    private $controllerEventResolver;

    /** @var RequestValidator */
    private $requestValidator;

    /** @var OpenAPIProviderCollectionInterface */
    private $providerCollection;

    /** @var ControllerEvent */
    private $event;

    public function setUp(): void
    {
        parent::setUp();

        $this->controllerEventResolver = $this->createStub(ControllerEventResolver::class);

        $this->requestValidator = $this->createStub(RequestValidator::class);

        $this->providerCollection = $this->createStub(OpenAPIProviderCollectionInterface::class);
        $this->providerCollection->method('get')
            ->willReturn($this->createStub(OpenAPIProviderInterface::class));

        $this->event = new ControllerEvent(
            $this->createStub(HttpKernelInterface::class),
            [new NoAnnotationController(), 'defaultAction'],
            $this->createStub(Request::class),
            HttpKernelInterface::MAIN_REQUEST
        );
    }

    public function testInterceptorImplementsInterface()
    {
        $this->assertTrue(
            in_array(
                RequestInterceptorInterface::class,
                class_implements(RequestInterceptorService::class)
            )
        );
    }

    /**
     * @param bool $isMainRequestValue
     * @param $getControllerValue
     * @param bool $expectedToCallResolveAsValidator
     * @param bool $expectedToCallValidate
     *
     * @return void
     *
     * @throws NonExistingErrorActionException
     * @throws NonExistingValidatorProfileException
     * @throws \ReflectionException
     */
    #[DataProvider('requestContextCheckingDataProvider')]
    public function testRequestContextChecking(
        bool $isMainRequestValue,
        $getControllerValue,
        bool $expectedToCallResolveAsValidator,
        bool $expectedToCallValidate
    ): void {
        $resolveAsValidatorCalled = false;
        $this->controllerEventResolver->method('resolveAsValidator')
            ->willReturnCallback(function () use (&$resolveAsValidatorCalled) {
                $resolveAsValidatorCalled = true;

                return new class implements ValidatorAnnotationInterface
            {
                    public function getProviderName(): string
                    {
                        return 'providerName';
                    }


                    public function getErrorActions(): array
                    {
                        return [];
                    }

                    public function getErrorMessageFormatter(): string
                    {
                        return BundleConfiguration::ERROR_MESSAGE_FORMATTER;
                    }
                };
            });

        $validateCalled = false;
        $this->requestValidator->method('validate')->willReturnCallback(function () use (&$validateCalled) {
            $validateCalled = true;
        });

        $interceptor = new RequestInterceptorService(
            $this->requestValidator,
            $this->providerCollection,
            $this->controllerEventResolver,
            [ BundleConfiguration::ERROR_MESSAGE_FORMATTER => BundleConfiguration::ERROR_MESSAGE_FORMATTER ],
            ['@service.name']
        );

        $event = new ControllerEvent(
            $this->createStub(HttpKernelInterface::class),
            $getControllerValue,
            $this->createStub(Request::class),
            $isMainRequestValue ? HttpKernelInterface::MAIN_REQUEST : HttpKernelInterface::SUB_REQUEST
        );
        $interceptor->onKernelController($event);

        $this->assertEquals($expectedToCallResolveAsValidator, $resolveAsValidatorCalled);
        $this->assertEquals($expectedToCallValidate, $validateCalled);
    }

    public static function requestContextCheckingDataProvider(): array
    {
        return [
            'NotMasterRequest__ValidController' => [
                'isMainRequestValue' => false,
                'getControllerValue' => [new NoAnnotationController(), 'defaultAction'],
                'expectedToCallResolveAsValidator' => false,
                'expectedToCallValidate' => false,
            ],
            'isMainRequest__InvalidController' => [
                'isMainRequestValue' => true,
                'getControllerValue' => function () {
                },
                'expectedToCallResolveAsValidator' => false,
                'expectedToCallValidate' => false,
            ],
            'NotMasterRequest__InvalidController' => [
                'isMainRequestValue' => false,
                'getControllerValue' => function () {
                },
                'expectedToCallResolveAsValidator' => false,
                'expectedToCallValidate' => false,
            ],
            'isMainRequest__ValidController' => [
                'isMainRequestValue' => true,
                'getControllerValue' => [new NoAnnotationController(), 'defaultAction'],
                'expectedToCallResolveAsValidator' => true,
                'expectedToCallValidate' => true,
            ],
        ];
    }

    public function testUndeterminableValidator(): void
    {
        $resolveAsValidatorCalled = false;
        $this->controllerEventResolver->method('resolveAsValidator')
            ->willReturnCallback(function () use (&$resolveAsValidatorCalled) {
                $resolveAsValidatorCalled = true;

                throw new UndeterminableValidatorException();
            });

        $validateCalled = false;
        $this->requestValidator->method('validate')->willReturnCallback(function () use (&$validateCalled) {
            $validateCalled = true;
        });

        $interceptor = new RequestInterceptorService(
            $this->requestValidator,
            $this->providerCollection,
            $this->controllerEventResolver,
            [ BundleConfiguration::ERROR_MESSAGE_FORMATTER => BundleConfiguration::ERROR_MESSAGE_FORMATTER ],
            ['@service.name']
        );

        $interceptor->onKernelController($this->event);

        $this->assertTrue($resolveAsValidatorCalled);
        $this->assertFalse($validateCalled);
    }

    /**
     * @param bool $throwValidationErrorException
     * @param bool $expectedGetErrorActionsCalled
     *
     * @return void
     *
     * @throws NonExistingErrorActionException
     * @throws NonExistingValidatorProfileException
     * @throws \ReflectionException
     */
    #[DataProvider('validityHandlingDataProvider')]
    public function testValidityHandling(
        bool $throwValidationErrorException,
        bool $expectedGetErrorActionsCalled
    ): void {
        $provider = $this->createStub(OpenAPIProviderInterface::class);
        $requestValidator = $this->createMock(RequestValidator::class);
        $providerCollection = $this->createMock(OpenAPIProviderCollectionInterface::class);
        $getErrorActionsCalled = false;
        $this->controllerEventResolver->method('resolveAsValidator')
            ->willReturnCallback(function () use (&$getErrorActionsCalled) {

                return new class ($getErrorActionsCalled) implements ValidatorAnnotationInterface
            {
                    private $getErrorActionsCalled;

                    public function __construct(&$getErrorActionsCalled)
                    {
                        $this->getErrorActionsCalled =& $getErrorActionsCalled;
                    }

                    public function getProviderName(): string
                    {
                        return 'providerName';
                    }


                    public function getErrorActions(): array
                    {
                        $this->getErrorActionsCalled = true;

                        return [];
                    }

                    public function getErrorMessageFormatter(): string
                    {
                        return BundleConfiguration::ERROR_MESSAGE_FORMATTER;
                    }
                };
            });

        $requestValidator->method('validate')
            ->willReturnCallback(function () use ($throwValidationErrorException) {
                if ($throwValidationErrorException) {
                    throw new ValidationErrorException(new \Exception());
                }
            });

        $providerCollection->expects($this->once())
            ->method('get')
            ->with('providerName')
            ->willReturn($provider);
        $requestValidator->expects($this->once())
            ->method('validate')
            ->with(
                $this->identicalTo($this->event->getRequest()),
                $this->identicalTo($provider)
            );

        $interceptor = new RequestInterceptorService(
            $requestValidator,
            $providerCollection,
            $this->controllerEventResolver,
            [ BundleConfiguration::ERROR_MESSAGE_FORMATTER => BundleConfiguration::ERROR_MESSAGE_FORMATTER ],
            ['@service.name']
        );
        $interceptor->onKernelController($this->event);

        $this->assertEquals($expectedGetErrorActionsCalled, $getErrorActionsCalled);
    }

    public static function validityHandlingDataProvider(): array
    {
        return [
            'invalid' => [
                'throwValidationErrorException' => true,
                'expectedGetErrorActionsCalled' => true,
            ],
            'valid' => [
                'throwValidationErrorException' => false,
                'expectedGetErrorActionsCalled' => false,
            ],
        ];
    }

    /**
     * @param array $argumentSettings
     * @param array $expectedErrorActions
     * @param bool $nonExistingErrorActionException
     *
     * @return void
     *
     * @throws NonExistingErrorActionException
     * @throws NonExistingValidatorProfileException
     * @throws \ReflectionException
     */
    #[DataProvider('actionTriggeringDataProvider')]
    public function testActionTriggering(
        array $argumentSettings,
        array $expectedErrorActions,
        bool $nonExistingErrorActionException
    ): void {
        $this->controllerEventResolver->method('resolveAsValidator')
            ->willReturnCallback(function () use ($argumentSettings) {

                return new class ($argumentSettings) implements ValidatorAnnotationInterface
            {
                    private $argumentSettings;

                    public function __construct($argumentSettings)
                    {
                        $this->argumentSettings = $argumentSettings;
                    }

                    public function getProviderName(): string
                    {
                        return 'providerName';
                    }


                    public function getErrorActions(): array
                    {
                        return $this->argumentSettings;
                    }

                    public function getErrorMessageFormatter(): string
                    {
                        return BundleConfiguration::ERROR_MESSAGE_FORMATTER;
                    }
                };
            });

        $exception = new ValidationErrorException(new \Exception());
        $this->requestValidator->method('validate')->willThrowException($exception);

        $calls = [];
        $interceptor = new RequestInterceptorService(
            $this->requestValidator,
            $this->providerCollection,
            $this->controllerEventResolver,
            [
                BundleConfiguration::ERROR_MESSAGE_FORMATTER => $this
                    ->createStub(ValidationErrorExceptionMessageFormatterInterface::class)
            ],
            [
                '@service.name1' => new TestAction('@service.name1', $calls),
                '@service.name2' => new TestAction('@service.name2', $calls),
                '@service.name3' => new TestAction('@service.name3', $calls),
                '@service.name4' => new TestAction('@service.name4', $calls),
            ]
        );

        if ($nonExistingErrorActionException) {
            $this->expectException(NonExistingErrorActionException::class);
        }

        $interceptor->onKernelController($this->event);

        if ($nonExistingErrorActionException === false) {
            $this->assertSame($expectedErrorActions, array_column($calls, 'service'));

            foreach ($calls as $call) {
                $this->assertSame($exception, $call['exception']);
                $this->assertSame($this->event, $call['event']);
            }
        }
    }

    public static function actionTriggeringDataProvider(): array
    {
        return [
            'correctSelection' => [
                'argumentSettings' => ['@service.name2', '@service.name3'],
                'expectedErrorActions' => ['@service.name2', '@service.name3'],
                'nonExistingErrorActionException' => false,
            ],
            'NonExistingErrorActionException' => [
                'argumentSettings' => ['@service.name2', '@service.name_non_existing'],
                'expectedErrorActions' => [],
                'nonExistingErrorActionException' => true,
            ],
        ];
    }
}
