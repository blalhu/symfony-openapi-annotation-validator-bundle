[![Codacy Badge](https://app.codacy.com/project/badge/Grade/8333976cb88b49268ceee334bbedde4e)](https://app.codacy.com/gh/blalhu/symfony-openapi-annotation-validator-bundle/dashboard?utm_source=gh&utm_medium=referral&utm_content=&utm_campaign=Badge_grade)
[![Quality gate status](https://sonarcloud.io/api/project_badges/measure?project=blalhu_symfony-openapi-annotation-validator-bundle&metric=alert_status)](https://sonarcloud.io/summary/new_code?id=blalhu_symfony-openapi-annotation-validator-bundle)
[![SymfonyInsight](https://insight.symfony.com/projects/c80b068e-b511-464b-b69a-4346bf4e5f54/mini.svg)](https://insight.symfony.com/projects/c80b068e-b511-464b-b69a-4346bf4e5f54)

# Symfony OpenAPI Annotation Validator Bundle

This Symfony bundle lets you opt into OpenAPI request validation with native PHP attributes on controllers. It intercepts requests before the controller runs and, behind the scenes, delegates validation to [`league/openapi-psr7-validator`](https://github.com/thephpleague/openapi-psr7-validator). This keeps validation logic out of your controllers.

## Requirements and Compatibility

This branch targets Symfony 7.4 and requires PHP 8.2 or later. CI tests on PHP 8.2.

## Installation

```shell
composer require pelso/openapi-validator-bundle
```

If the bundle is missing from `config/bundles.php`, add this entry to the returned array.

```php
Pelso\OpenAPIValidatorBundle\PelsoOpenAPIValidatorBundle::class => ['all' => true],
```

## Quick Start

Save this minimal definition as `config/openapi.yaml`.

```yaml
openapi: 3.0.3
info:
  title: Example API
  version: '1.0.0'
paths:
  /hello:
    get:
      parameters:
        - name: name
          in: query
          required: true
          schema:
            type: string
      responses:
        '200':
          description: A greeting
```

Register it as the `default` provider in `config/packages/pelso_open_api_validator_bundle.yaml`.

```yaml
pelso_open_api_validator_bundle:
  openapi_yaml_list:
    - name: default
      uri: '%kernel.project_dir%/config/openapi.yaml'
```

Add `#[DefaultValidator]` to a controller action. This example uses Symfony attribute routing.

```php
<?php

namespace App\Controller;

use Pelso\OpenAPIValidatorBundle\Annotation\DefaultValidator;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

final class HelloController
{
    #[Route('/hello', methods: ['GET'])]
    #[DefaultValidator]
    public function __invoke(Request $request): JsonResponse
    {
        return new JsonResponse(['hello' => $request->query->get('name')]);
    }
}
```

`GET /hello?name=Ada` reaches the controller and returns `{"hello":"Ada"}`. `GET /hello` returns HTTP 400 because `name` is required. `#[DefaultValidator]` also logs the validation failure.

## Configuration Examples

### Reuse a named profile

Add the following under the existing `pelso_open_api_validator_bundle` key. The profile uses the same spec and keeps the HTTP 400 response and logging.

```yaml
profiles:
  - profile_name: public_api
    provider_name: default
    error_actions:
      - '@pelso.openapi_validator_bundle.error_action.bad_request_response'
      - '@pelso.openapi_validator_bundle.error_action.log'
```

Replace `#[DefaultValidator]` with `#[ValidatorProfile(profileName: 'public_api')]` and import `Pelso\OpenAPIValidatorBundle\Annotation\ValidatorProfile`. You can apply the profile to individual actions or to the controller class.

### Configure a validator directly

Import `Pelso\OpenAPIValidatorBundle\Annotation\Validator` and use this attribute in place of `#[DefaultValidator]` to specify the provider and error actions directly.

```php
#[Validator(
    providerName: 'default',
    errorActions: ['@pelso.openapi_validator_bundle.error_action.bad_request_response'],
)]
```

Omit `errorMessageFormatter` or pass `null` to use the default formatter. For a custom formatter, pass its service reference as `errorMessageFormatter`.

The bundle checks validator types in the order listed in `pelso_open_api_validator_bundle.annotations`. For each type, it checks the controller method first, then the controller class. The first match wins.

### Use a custom OpenAPI provider

If your application supplies its OpenAPI definition through a service, implement `Pelso\OpenAPIValidatorBundle\Provider\OpenAPIProviderInterface` and register the implementation as a Symfony service. For example, a provider that receives a YAML string can delegate parsing and validator construction to the bundle's `YAMLOpenAPIProvider`.

Add the service under `pelso_open_api_validator_bundle` and set your profile's `provider_name` to `application_spec`.

```yaml
openapi_provider_list:
  - name: application_spec
    service: '@App\OpenApi\ApplicationSpecProvider'
```

## Validation Errors

The bad request action returns HTTP 400 with `Content-Type: application/problem+json`. Its response includes `type`, `title`, `status`, and `detail`.

### Override the error formatter

To give clients a consistent message, create `src/OpenApi/PublicErrorFormatter.php`.

```php
<?php

namespace App\OpenApi;

use Pelso\OpenAPIValidatorBundle\Exceptions\ValidationErrorException;
use Pelso\OpenAPIValidatorBundle\Formatter\ValidationErrorExceptionMessageFormatterInterface;

final class PublicErrorFormatter implements ValidationErrorExceptionMessageFormatterInterface
{
    public function format(ValidationErrorException $exception): string
    {
        return 'The request does not match the API definition.';
    }
}
```

Register and tag it in `config/services.yaml`.

```yaml
services:
  App\OpenApi\PublicErrorFormatter:
    tags: ['pelso.validation_error_message_formatter']
```

Add `error_message_formatter: '@App\OpenApi\PublicErrorFormatter'` to the `public_api` profile. The formatter supplies the message used by the profile's error actions, including the response detail and the log message.

## Migrate from Doctrine annotations

Convert the bundle's controller docblock annotations to native attributes. The bundle reads validation metadata through PHP reflection, so old `@...` declarations will no longer activate validation.

| Doctrine annotation | Native PHP attribute |
| --- | --- |
| `@DefaultValidator` | `#[DefaultValidator]` |
| `@Validator(providerName="default", errorActions={"@app.error_action"})` | `#[Validator(providerName: 'default', errorActions: ['@app.error_action'])]` |
| `@ValidatorProfile(profileName="public_api")` | `#[ValidatorProfile(profileName: 'public_api')]` |

Keep the existing validator imports under `Pelso\OpenAPIValidatorBundle\Annotation` and apply each attribute to the same controller class or method. The `annotations` configuration key still lists the supported validator classes.

For custom validators, replace Doctrine's `@Annotation` and `@Target` markers with `#[\Attribute(\Attribute::TARGET_CLASS | \Attribute::TARGET_METHOD)]` or the targets your validator supports. Accept attribute arguments in the constructor, keep implementing `ValidatorAnnotationInterface`, and list the class in `annotations`.

If you also migrate Symfony routes from `@Route` to `#[Route]`, update the route import to `Symfony\Component\Routing\Attribute\Route` and use an attribute route loader. Remove `doctrine/annotations` from your application if you no longer use it elsewhere.

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md) for issue reporting, local setup, and pull requests.

## License

[MIT](LICENSE)
