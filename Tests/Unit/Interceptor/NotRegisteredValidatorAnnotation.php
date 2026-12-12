<?php

namespace Pelso\OpenAPIValidatorBundle\Tests\Unit\Interceptor;

use Attribute;
use Pelso\OpenAPIValidatorBundle\Annotation\ValidatorAnnotationInterface;

#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_METHOD)]
class NotRegisteredValidatorAnnotation implements ValidatorAnnotationInterface
{
    public function getProviderName(): string
    {
        return 'not-registered';
    }

    public function getErrorActions(): array
    {
        return ['not-registered'];
    }

    public function getErrorMessageFormatter(): string
    {
        return 'fubar';
    }
}
