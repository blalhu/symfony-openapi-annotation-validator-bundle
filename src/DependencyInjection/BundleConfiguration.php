<?php

namespace Pelso\OpenAPIValidatorBundle\DependencyInjection;

use Pelso\OpenAPIValidatorBundle\Annotation\DefaultValidator;
use Pelso\OpenAPIValidatorBundle\Annotation\Validator;
use Pelso\OpenAPIValidatorBundle\Annotation\ValidatorAnnotationInterface;
use Pelso\OpenAPIValidatorBundle\Annotation\ValidatorProfile;
use Symfony\Component\Config\Definition\Builder\ArrayNodeDefinition;
use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

class BundleConfiguration implements ConfigurationInterface
{
    public const REQUEST_INTERCEPTOR = 'pelso.openapi_validator_bundle.request_interceptor';
    public const VALIDATOR = 'pelso.openapi_validator_bundle.validator';
    public const PROVIDER_COLLECTION = 'pelso.openapi_validator_bundle.provider_collection';
    public const ERROR_MESSAGE_FORMATTER = 'pelso.openapi_validator_bundle.validation_error_message_formatter.default';

    /**
     * @inheritDoc
     */
    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder('pelso_open_api_validator_bundle');
        /** @var ArrayNodeDefinition $rootNode */
        $rootNode = $treeBuilder->getRootNode();

        $children = $rootNode->children();
        $children->scalarNode('interceptor')->defaultValue('@' . self::REQUEST_INTERCEPTOR);
        $children->scalarNode('validator')->defaultValue('@' . self::VALIDATOR);
        $children->scalarNode('definition_provider_collection')->defaultValue('@' . self::PROVIDER_COLLECTION);

        $annotationsNode = $children->arrayNode('annotations');
        $annotationsNode->scalarPrototype();
        $annotationsNode->defaultValue([
            Validator::class,
            DefaultValidator::class,
            ValidatorProfile::class
        ]);
        $annotationsNode->validate()
            ->ifTrue(function (array $annotations): bool {
                foreach ($annotations as $annotation) {
                    if (
                        is_string($annotation) === false
                        || (
                            $annotation !== ValidatorProfile::class
                            && is_a($annotation, ValidatorAnnotationInterface::class, true) === false
                        )
                    ) {
                        return true;
                    }
                }

                return false;
            })
            ->thenInvalid('Annotations must implement ValidatorAnnotationInterface or ValidatorProfile!')
            ->end();

        $providerList = $children->arrayNode('openapi_provider_list')->defaultValue([]);
        $providerFields = $providerList->arrayPrototype()->children();
        $providerFields->scalarNode('name')->isRequired()->cannotBeEmpty();
        $providerFields->scalarNode('service')->isRequired()->cannotBeEmpty();
        $providerList->validate()
            ->ifTrue(function (array $value): bool {
                /** @var array<array<string, mixed>> $value */
                return $this->arrayFieldUniquenessChecker('name', $value);
            })
            ->thenInvalid('Each openapi_provider_list.[].name must be unique.')
            ->end();

        $yamlList = $children->arrayNode('openapi_yaml_list')->defaultValue([]);
        $yamlFields = $yamlList->arrayPrototype()->children();
        $yamlFields->scalarNode('name')->isRequired()->cannotBeEmpty();
        $yamlFields->scalarNode('uri')->isRequired()->cannotBeEmpty();
        $yamlList->validate()
            ->ifTrue(function (array $value): bool {
                /** @var array<array<string, mixed>> $value */
                return $this->arrayFieldUniquenessChecker('name', $value);
            })
            ->thenInvalid('Each openapi_yaml_list.[].name must be unique.')
            ->end();

        $jsonList = $children->arrayNode('openapi_json_list')->defaultValue([]);
        $jsonFields = $jsonList->arrayPrototype()->children();
        $jsonFields->scalarNode('name')->isRequired()->cannotBeEmpty();
        $jsonFields->scalarNode('uri')->isRequired()->cannotBeEmpty();
        $jsonList->validate()
            ->ifTrue(function (array $value): bool {
                /** @var array<array<string, mixed>> $value */
                return $this->arrayFieldUniquenessChecker('name', $value);
            })
            ->thenInvalid('Each openapi_json_list.[].name must be unique.')
            ->end();

        $profiles = $children->arrayNode('profiles')->defaultValue([]);
        $profileFields = $profiles->arrayPrototype()->children();
        $profileFields->scalarNode('profile_name')->isRequired()->cannotBeEmpty();
        $profileFields->scalarNode('provider_name')->isRequired()->cannotBeEmpty();
        $profileFields->scalarNode('error_message_formatter')->defaultValue('@' . self::ERROR_MESSAGE_FORMATTER);
        $profileFields->arrayNode('error_actions')
            ->isRequired()
            ->requiresAtLeastOneElement()
            ->scalarPrototype()
            ->cannotBeEmpty()
            ->validate()
            ->ifTrue(function ($value) {
                return is_string($value) === false;
            })
            ->thenInvalid('Each error_action must be a string.')
            ->end();

        $profiles->validate()
            ->ifTrue(function (array $value): bool {
                /** @var array<array<string, mixed>> $value */
                return $this->arrayFieldUniquenessChecker('profile_name', $value);
            })
            ->thenInvalid('Each profile_name must be unique.')
            ->end();

        $rootNode->validate()
            ->ifTrue(function (array $config): bool {
                /** @var array<array<string, mixed>> $providerList */
                $providerList = $config['openapi_provider_list'];
                /** @var array<array<string, mixed>> $yamlList */
                $yamlList = $config['openapi_yaml_list'];
                /** @var array<array<string, mixed>> $jsonList */
                $jsonList = $config['openapi_json_list'];

                return $this->arrayFieldUniquenessChecker('name', array_merge($providerList, $yamlList, $jsonList));
            })
            ->thenInvalid('Names must be unique across openapi_provider_list, openapi_yaml_list and openapi_json_list.')
            ->end();

        return $treeBuilder;
    }

    /** @param array<array<string, mixed>> $array */
    private function arrayFieldUniquenessChecker(
        string $fieldName,
        array $array
    ): bool {
        $names = array_column($array, $fieldName);

        return count($names) !== count(array_unique($names));
    }
}
