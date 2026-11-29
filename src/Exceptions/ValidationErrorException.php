<?php

namespace Pelso\OpenAPIValidatorBundle\Exceptions;

class ValidationErrorException extends \Exception
{
    /**
     * @param string $message
     * @param int $code
     */
    public function __construct(
        \Throwable $previous,
        $message = "",
        $code = 0
    ) {
        parent::__construct($message, $code, $previous);
    }
}
