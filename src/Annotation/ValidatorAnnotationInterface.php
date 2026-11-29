<?php

namespace Pelso\OpenAPIValidatorBundle\Annotation;

use Pelso\OpenAPIValidatorBundle\Action\ErrorActionInterface;

interface ValidatorAnnotationInterface
{
    public function getProviderName(): string;

    /**
     * @return string[]
     */
    public function getErrorActions(): array;

    public function getErrorMessageFormatter(): string;
}
