<?php

namespace Pelso\OpenAPIValidatorBundle\Annotation;

use Attribute;
use Pelso\OpenAPIValidatorBundle\DependencyInjection\BundleConfiguration;

#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_METHOD)]
final class Validator implements ValidatorAnnotationInterface
{
    use ValidatorAnnotationErrorActionTrait;

    /** @var string */
    private readonly string $providerName;

    /** @var string[] */
    private readonly array $errorActions;

    /** @var string */
    private readonly string $errorMessageFormatter;

    /**
     * @param string $providerName
     * @param string[] $errorActions
     * @param string|null $errorMessageFormatter
     */
    public function __construct(
        string $providerName,
        array $errorActions,
        ?string $errorMessageFormatter = null
    ) {
        $this->providerName = $providerName;
        $this->errorActions = $errorActions;
        $this->errorMessageFormatter = $errorMessageFormatter ?? '@' . BundleConfiguration::ERROR_MESSAGE_FORMATTER;
    }

    /**
     * @return string
     */
    public function getProviderName(): string
    {
        return $this->providerName;
    }

    /**
     * @return string
     */
    public function getErrorMessageFormatter(): string
    {
        return $this->errorMessageFormatter;
    }
}
