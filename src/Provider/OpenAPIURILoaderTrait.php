<?php

namespace Pelso\OpenAPIValidatorBundle\Provider;

trait OpenAPIURILoaderTrait
{
    /**
     * @param string $fileURI
     * @return string
     */
    private function loadOpenApiURIResource(string $fileURI): string
    {
        $failureMessage = sprintf('Cannot read file with given URI (%s)', $fileURI);
        set_error_handler(
            static function (int $severity, string $message, string $file, int $line) use ($failureMessage) {
                throw new \InvalidArgumentException(
                    $failureMessage,
                    0,
                    new \ErrorException($message, 0, $severity, $file, $line)
                );
            },
            E_WARNING
        );

        try {
            $openAPIContent = file_get_contents($fileURI);
        } finally {
            restore_error_handler();
        }

        if (!$openAPIContent) {
            throw new \InvalidArgumentException($failureMessage);
        }

        return $openAPIContent;
    }
}
