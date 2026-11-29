<?php

namespace Pelso\OpenAPIValidatorBundle\Provider;

use cebe\openapi\exceptions\TypeErrorException;
use Pelso\OpenAPIValidatorBundle\Exceptions\InvalidOpenAPISchemeException;
use Pelso\OpenAPIValidatorBundle\Exceptions\ResourceParseError;
use Symfony\Component\Yaml\Exception\ParseException;
use Symfony\Component\Yaml\Yaml;

class YAMLOpenAPIProvider extends AbstractOpenAPIProvider implements OpenAPIProviderInterface
{
    /**
     * @param string $openAPIContent
     * @throws TypeErrorException|InvalidOpenAPISchemeException|ResourceParseError
     */
    public function __construct(string $openAPIContent)
    {
        try {
            $openAPIArray = Yaml::parse($openAPIContent);
        } catch (ParseException $exception) {
            throw new ResourceParseError(
                'Cannot parse yaml content!',
                $exception->getCode(),
                $exception
            );
        }

        if (is_array($openAPIArray) === false) {
            throw new InvalidOpenAPISchemeException();
        }

        parent::__construct($openAPIArray);
    }
}
