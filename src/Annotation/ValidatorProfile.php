<?php

namespace Pelso\OpenAPIValidatorBundle\Annotation;

use Attribute;

#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_METHOD)]
final class ValidatorProfile
{
    public function __construct(public readonly string $profileName)
    {
    }
}
