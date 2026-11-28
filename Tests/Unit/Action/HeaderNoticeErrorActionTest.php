<?php

namespace Pelso\OpenAPIValidatorBundle\Tests\Unit\Action;

use Pelso\OpenAPIValidatorBundle\Action\ErrorActionInterface;
use Pelso\OpenAPIValidatorBundle\Action\HeaderNoticeErrorAction;
use Pelso\OpenAPIValidatorBundle\Exceptions\ValidationErrorException;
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
        $eventMock = $this->createMock(ControllerEvent::class);
        $eventMock->method('getRequest')->willReturn(new class
        {
            public $headers;

            public function __construct()
            {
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
        });

        (new HeaderNoticeErrorAction())->triggerAction(
            self::EXCEPTION_TEXT,
            new ValidationErrorException(
                new \Exception(
                    '----'
                )
            ),
            $eventMock
        );

        $this->assertEquals(
            self::EXCEPTION_TEXT,
            $eventMock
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
