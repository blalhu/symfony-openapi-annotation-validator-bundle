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
                public $headers;

                public function __construct()
                {
                    parent::__construct();

                    $this->headers = new class
                    {
                        private $headers = [];

                        public function set(string $name, string $value)
                        {
                            $this->headers[$name] = $value;
                        }

                        public function get(string $name): string
                        {
                            return $this->headers[$name];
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
