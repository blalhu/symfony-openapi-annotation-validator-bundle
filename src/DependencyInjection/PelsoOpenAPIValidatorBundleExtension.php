<?php

namespace Pelso\OpenAPIValidatorBundle\DependencyInjection;

use Pelso\OpenAPIValidatorBundle\Action\BadRequestResponseErrorAction;
use Pelso\OpenAPIValidatorBundle\Action\ExceptionErrorAction;
use Pelso\OpenAPIValidatorBundle\Action\HeaderNoticeErrorAction;
use Pelso\OpenAPIValidatorBundle\Action\LogErrorAction;
use Pelso\OpenAPIValidatorBundle\Collection\OpenAPIProviderCollection;
use Pelso\OpenAPIValidatorBundle\Formatter\PassThroughErrorExceptionMessageFormatter;
use Pelso\OpenAPIValidatorBundle\Interceptor\RequestInterceptorService;
use Pelso\OpenAPIValidatorBundle\Resolver\ControllerEventResolver;
use Pelso\OpenAPIValidatorBundle\Resolver\ValidatorProfileResolver;
use Pelso\OpenAPIValidatorBundle\Validator\RequestValidator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Reference;

class PelsoOpenAPIValidatorBundleExtension extends Extension
{
    /** @param array<array<string, mixed>> $configs */
    public function load(array $configs, ContainerBuilder $container)
    {
        $configuration = new BundleConfiguration();
        $configs = $this->processConfiguration($configuration, $configs);

        $container->setParameter(
            'pelso_open_api_validator_bundle.openapi_provider_list',
            $configs['openapi_provider_list']
        );
        $container->setParameter(
            'pelso_open_api_validator_bundle.openapi_yaml_list',
            $configs['openapi_yaml_list']
        );
        $container->setParameter(
            'pelso_open_api_validator_bundle.openapi_json_list',
            $configs['openapi_json_list']
        );

        $container = $this->defineErrorActions($configs, $container);
        $container = $this->defineDefaultFormatter($configs, $container);

        $container = $this->defineRequestInterceptor($configs, $container);
        $container = $this->defineValidator($configs, $container);
        $container = $this->defineProviderCollection($configs, $container);

        $container = $this->defineValidatorProfileResolver($configs, $container);
        $container = $this->defineControllerEventResolver($configs, $container);
    }

    /** @param array<string, mixed> $configs */
    private function defineErrorActions(array $configs, ContainerBuilder $container): ContainerBuilder
    {
        $container
            ->register('pelso.openapi_validator_bundle.error_action.bad_request_response')
            ->setClass(BadRequestResponseErrorAction::class)
            ->addTag('pelso.error_action');

        $container
            ->register('pelso.openapi_validator_bundle.error_action.exception')
            ->setClass(ExceptionErrorAction::class)
            ->addTag('pelso.error_action');

        $container
            ->register('pelso.openapi_validator_bundle.error_action.header_notice')
            ->setClass(HeaderNoticeErrorAction::class)
            ->addTag('pelso.error_action');

        $container
            ->register('pelso.openapi_validator_bundle.error_action.log')
            ->setClass(LogErrorAction::class)
            ->addArgument(new Reference('logger'))
            ->addTag('pelso.error_action');

        return $container;
    }

    /** @param array<string, mixed> $configs */
    private function defineRequestInterceptor(array $configs, ContainerBuilder $container): ContainerBuilder
    {
        if ($configs['interceptor'] !== '@' . BundleConfiguration::REQUEST_INTERCEPTOR) {
            $container->setAlias(
                BundleConfiguration::REQUEST_INTERCEPTOR,
                preg_replace('/^\@/', '', $configs['interceptor'])
            );
        } else {
            $container
                ->register(BundleConfiguration::REQUEST_INTERCEPTOR)
                ->setClass(RequestInterceptorService::class)
                ->addArgument(new Reference(BundleConfiguration::VALIDATOR))
                ->addArgument(new Reference(BundleConfiguration::PROVIDER_COLLECTION))
                ->addArgument(new Reference(ControllerEventResolver::class))
                ->addArgument(
                    $this->getServiceList(
                        array_keys($container->findTaggedServiceIds('pelso.validation_error_message_formatter'))
                    )
                )
                ->addArgument(
                    $this->getServiceList(
                        array_keys($container->findTaggedServiceIds('pelso.error_action'))
                    )
                )
                ->addTag('kernel.event_listener', ['event' => 'kernel.controller']);
        }

        return $container;
    }

    /**
     * @param string[] $serviceIds
     * @return array<string, Reference>
     */
    private function getServiceList(array $serviceIds): array
    {
        return array_combine(
            array_map(
                function (string $serviceId): string {
                    return '@'.$serviceId;
                },
                $serviceIds
            ),
            array_map(
                function (string $serviceId) {
                    return new Reference($serviceId);
                },
                $serviceIds
            )
        );
    }

    /** @param array<string, mixed> $configs */
    private function defineValidator(array $configs, ContainerBuilder $container): ContainerBuilder
    {
        if ($configs['validator'] !== '@' . BundleConfiguration::VALIDATOR) {
            $container->setAlias(
                BundleConfiguration::VALIDATOR,
                preg_replace('/^\@/', '', $configs['validator'])
            );
        } else {
            $container
                ->register(BundleConfiguration::VALIDATOR)
                ->setClass(RequestValidator::class);
        }

        return $container;
    }

    /** @param array<string, mixed> $configs */
    private function defineProviderCollection(array $configs, ContainerBuilder $container): ContainerBuilder
    {
        if ($configs['definition_provider_collection'] !== '@' . BundleConfiguration::PROVIDER_COLLECTION) {
            $container->setAlias(
                BundleConfiguration::PROVIDER_COLLECTION,
                preg_replace('/^\@/', '', $configs['definition_provider_collection'])
            );
        } else {
            $container
                ->register(BundleConfiguration::PROVIDER_COLLECTION)
                ->setClass(OpenAPIProviderCollection::class)
                ->addArgument(
                    array_map(
                        function (array $serviceDefinition): array {
                            $serviceDefinition['service'] = new Reference(
                                ltrim(
                                    $serviceDefinition['service'],
                                    '@'
                                )
                            );

                            return $serviceDefinition;
                        },
                        $configs['openapi_provider_list']
                    )
                )
                ->addArgument('%pelso_open_api_validator_bundle.openapi_yaml_list%')
                ->addArgument('%pelso_open_api_validator_bundle.openapi_json_list%');
        }

        return $container;
    }

    /** @param array<string, mixed> $configs */
    private function defineValidatorProfileResolver(
        array $configs,
        ContainerBuilder $container
    ): ContainerBuilder {
        $container
            ->register(ValidatorProfileResolver::class)
            ->setClass(ValidatorProfileResolver::class)
            ->addArgument($configs)
        ;

        return $container;
    }

    /** @param array<string, mixed> $configs */
    private function defineControllerEventResolver(
        array $configs,
        ContainerBuilder $container
    ): ContainerBuilder {
        $container
            ->register(ControllerEventResolver::class)
            ->setClass(ControllerEventResolver::class)
            ->addArgument(new Reference(ValidatorProfileResolver::class))
            ->addArgument($configs['annotations'])
        ;

        return $container;
    }

    /** @param array<string, mixed> $configs */
    public function defineDefaultFormatter(
        array $configs,
        ContainerBuilder $container
    ): ContainerBuilder {
        $container
            ->register(BundleConfiguration::ERROR_MESSAGE_FORMATTER)
            ->setClass(PassThroughErrorExceptionMessageFormatter::class)
            ->addTag('pelso.validation_error_message_formatter');

        return $container;
    }
}
