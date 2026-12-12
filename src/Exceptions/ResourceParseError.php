<?php

namespace Pelso\OpenAPIValidatorBundle\Exceptions;

class ResourceParseError extends \ParseError
{
    /**
     * @param string $message
     * @param int $code
     */
    public function __construct($message = "OpenAPI resource parse error!", $code = 0, ?\Throwable $previous = null)
    {
        parent::__construct($message, $code, $previous);
    }
}
