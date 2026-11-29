<?php

namespace Pelso\OpenAPIValidatorBundle\Provider;

use cebe\openapi\exceptions\TypeErrorException;
use Pelso\OpenAPIValidatorBundle\Exceptions\InvalidOpenAPISchemeException;
use Pelso\OpenAPIValidatorBundle\Exceptions\ResourceParseError;

class JSONOpenAPIProvider extends AbstractOpenAPIProvider implements OpenAPIProviderInterface
{
    /**
     * @param string $openAPIContent
     * @throws TypeErrorException|InvalidOpenAPISchemeException|ResourceParseError
     */
    public function __construct(string $openAPIContent)
    {
        $openAPIArray = json_decode($openAPIContent, true);
        if ($openAPIArray === null && json_last_error() !== JSON_ERROR_NONE) {
            throw new ResourceParseError('Cannot parse json content!');
        }

        if (is_array($openAPIArray) === false) {
            throw new InvalidOpenAPISchemeException();
        }

        parent::__construct($openAPIArray);
    }
}
