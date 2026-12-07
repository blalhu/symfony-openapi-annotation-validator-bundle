<?php

namespace Pelso\OpenAPIValidatorBundle\Exceptions;

class ValidationErrorException extends \Exception
{
    /** @var \Throwable */
    private $originalException;

    /**
     * @param string $message
     * @param int $code
     */
    public function __construct(
        \Throwable $originalException,
        $message = "",
        $code = 0
    ) {
        parent::__construct($message, $code);
        $this->originalException = $originalException;
    }

    /**
     * @return \Throwable
     */
    public function getOriginalException(): \Throwable
    {
        return $this->originalException;
    }
}
