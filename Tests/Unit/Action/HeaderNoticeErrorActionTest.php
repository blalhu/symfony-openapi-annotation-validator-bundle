<?php

namespace Pelso\OpenAPIValidatorBundle\Tests\Unit\Action;

use Pelso\OpenAPIValidatorBundle\Action\ErrorActionInterface;
use Pelso\OpenAPIValidatorBundle\Action\HeaderNoticeErrorAction;
use Pelso\OpenAPIValidatorBundle\Exceptions\ValidationErrorException;
use Pelso\OpenAPIValidatorBundle\Tests\Unit\Interceptor\NoAnnotationController;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\HttpFoundation\HeaderBag;

class HeaderNoticeErrorActionTest extends TestCase
{
    private const EXCEPTION_TEXT = 'Literal test exception message.';

    public function testImplementation(): void
    {
        $this->assertTrue(
            in_array(
                ErrorActionInterface::class,
                class_implements(new HeaderNoticeErrorAction())
            )
        );
    }

    public function testHeaderContent(): void
    {
        $event = new ControllerEvent(
            $this->createMock(HttpKernelInterface::class),
            [new NoAnnotationController(), 'defaultAction'],
            new class extends Request
            {
                public HeaderBag $headers;

                public function __construct()
                {
                    parent::__construct();

                    $this->headers = new class extends HeaderBag
                    {
                        protected array $headers = [];

                        public function set(string $key, string|null|array $values, ?bool $replace = null): void
                        {
                            $this->headers[$key] = $values;
                        }

                        public function get(string $key, ?string $default = null): string
                        {
                            return $this->headers[$key];
                        }
                    };
                }
            },
            HttpKernelInterface::MAIN_REQUEST
        );

        (new HeaderNoticeErrorAction())->triggerAction(
            self::EXCEPTION_TEXT,
            new ValidationErrorException(
                new \Exception(
                    '----'
                )
            ),
            $event
        );

        $this->assertEquals(
            self::EXCEPTION_TEXT,
            $event
                ->getRequest()
                ->headers
            ->get(HeaderNoticeErrorAction::HEADER_KEY)
        );
    }

    public function testSymfonyHeaderName(): void
    {
        $this->assertEquals('x-pelso-openapi-validation-error', HeaderNoticeErrorAction::getGeneratedHeaderKey());
    }
}
