<?php

namespace Pelso\OpenAPIValidatorBundle\Annotation;

use Attribute;
use Pelso\OpenAPIValidatorBundle\DependencyInjection\BundleConfiguration;

#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_METHOD)]
final class DefaultValidator implements ValidatorAnnotationInterface
{
    use ValidatorAnnotationErrorActionTrait;

    /** @var string[] */
    private array $errorActions = [
        '@pelso.openapi_validator_bundle.error_action.bad_request_response',
        '@pelso.openapi_validator_bundle.error_action.log',
    ];

    public function getProviderName(): string
    {
        return 'default';
    }

    public function getErrorMessageFormatter(): string
    {
        return '@' . BundleConfiguration::ERROR_MESSAGE_FORMATTER;
    }
}
