<?php

namespace Pelso\OpenAPIValidatorBundle\Provider;

use League\OpenAPIValidation\PSR7\ValidatorBuilder;

interface OpenAPIProviderInterface
{
    /**
     * @return array<array-key, mixed>
     */
    public function getArray(): array;

    public function getValidatorBuilder(): ValidatorBuilder;
}
