[![Codacy (6.4)](https://app.codacy.com/project/badge/Grade/8333976cb88b49268ceee334bbedde4e?branch=6.4)](https://app.codacy.com/gh/blalhu/symfony-openapi-annotation-validator-bundle/dashboard?branch=6.4)
[![SymfonyInsight (project)](https://insight.symfony.com/projects/c80b068e-b511-464b-b69a-4346bf4e5f54/mini.svg)](https://insight.symfony.com/projects/c80b068e-b511-464b-b69a-4346bf4e5f54)

# Symfony OpenAPI Annotation Validator Bundle

This Symfony bundle lets you opt into OpenAPI request validation with native PHP attributes on controllers. It intercepts requests before the controller runs and, behind the scenes, delegates validation to [`league/openapi-psr7-validator`](https://github.com/thephpleague/openapi-psr7-validator). This keeps validation logic out of your controllers.

## Requirements and Compatibility

| Bundle line (planned) | Symfony | Minimum PHP |
| --- | --- | --- |
| 4.x | `^8.2` | 8.4 |
| 3.x | `^7.4` | 8.2 |
| 2.x | `^6.4` | 8.1 |
| 1.x | `5.4.*` | 7.2.5 |

This branch targets Symfony 6.4 and requires PHP 8.1 or later. CI tests on PHP 8.1.

The bundle supports OpenAPI 3.0.x definitions in YAML and JSON. Support for newer specifications depends on the underlying validator and is not guaranteed.

## Installation

```shell
composer require pelso/openapi-validator-bundle
```

If the bundle is missing from `config/bundles.php`, add this entry to the returned array.

```php
Pelso\OpenAPIValidatorBundle\PelsoOpenAPIValidatorBundle::class => ['all' => true],
```

## Controller validation examples

Choose one example. Each pairs a complete `config/packages/pelso_open_api_validator_bundle.yaml` configuration with `src/Controller/HelloController.php`.

All three assume your existing OpenAPI definition at `config/openapi.yaml` declares `GET /hello` with a required string query parameter named `name`. With that definition, `GET /hello?name=Ada` returns `{"hello":"Ada"}` and `GET /hello` returns HTTP 400.

### `#[DefaultValidator]`

Use the built-in defaults to return HTTP 400 and log the validation failure. The provider must be named `default`.

```yaml
pelso_open_api_validator_bundle:
  openapi_yaml_list:
    - name: default
      uri: '%kernel.project_dir%/config/openapi.yaml'
```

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
    public function hello(Request $request): JsonResponse
    {
        return new JsonResponse(['hello' => $request->query->get('name')]);
    }
}
```

### `#[Validator]`

Match `providerName` to the YAML provider name and choose the error actions on the method. This example returns HTTP 400 without invoking the bundle’s log action.

```yaml
pelso_open_api_validator_bundle:
  openapi_yaml_list:
    - name: greetings
      uri: '%kernel.project_dir%/config/openapi.yaml'
```

```php
<?php

namespace App\Controller;

use Pelso\OpenAPIValidatorBundle\Annotation\Validator;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

final class HelloController
{
    #[Route('/hello', methods: ['GET'])]
    #[Validator(
        providerName: 'greetings',
        errorActions: ['@pelso.openapi_validator_bundle.error_action.bad_request_response'],
    )]
    public function hello(Request $request): JsonResponse
    {
        return new JsonResponse(['hello' => $request->query->get('name')]);
    }
}
```

Omit `errorMessageFormatter` or pass `null` to use the default formatter. For a custom formatter, pass its service reference as `errorMessageFormatter`.

### `#[ValidatorProfile]`

Share validation settings across controllers. The attribute selects `public_api`, whose `provider_name` refers to `greetings`. This profile returns HTTP 400 and logs the failure.

```yaml
pelso_open_api_validator_bundle:
  openapi_yaml_list:
    - name: greetings
      uri: '%kernel.project_dir%/config/openapi.yaml'
  profiles:
    - profile_name: public_api
      provider_name: greetings
      error_actions:
        - '@pelso.openapi_validator_bundle.error_action.bad_request_response'
        - '@pelso.openapi_validator_bundle.error_action.log'
```

```php
<?php

namespace App\Controller;

use Pelso\OpenAPIValidatorBundle\Annotation\ValidatorProfile;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

final class HelloController
{
    #[Route('/hello', methods: ['GET'])]
    #[ValidatorProfile(profileName: 'public_api')]
    public function hello(Request $request): JsonResponse
    {
        return new JsonResponse(['hello' => $request->query->get('name')]);
    }
}
```

### Attribute precedence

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

### Built-in error actions

When validation fails, the bundle runs the actions in the order listed in `#[Validator]`'s `errorActions` or a profile's `error_actions`. Use the same service references in PHP and YAML.

| Service reference | What happens on failure |
| --- | --- |
| `@pelso.openapi_validator_bundle.error_action.bad_request_response` | Replaces the original controller with one that returns HTTP 400 and an `application/problem+json` body containing `type`, `title`, `status` and `detail`. Subsequent actions still run. |
| `@pelso.openapi_validator_bundle.error_action.log` | Logs the formatted message at the `error` level with the exception in the log context. Used alone, it lets the controller run. |
| `@pelso.openapi_validator_bundle.error_action.header_notice` | Sets `X-Pelso-OpenAPI-Validation-Error` on the incoming **request** so the controller can read the formatted message. It does not add a response header or stop the controller. |
| `@pelso.openapi_validator_bundle.error_action.exception` | Throws a `ValidationErrorException` with the formatted message. Symfony handles the exception and subsequent actions do not run. |

`#[DefaultValidator]` combines `bad_request_response` and `log`. To log a failure before throwing an exception, put `log` before `exception`.

### Extend a built-in error action

All four actions implement `ErrorActionInterface`. You can extend a built-in class or replace its service with your own implementation of that interface. Registering a new service with only the `pelso.error_action` tag does not make its ID available to the interceptor.

For example, create `src/OpenApi/MarkInvalidRequest.php` to store the formatted message for a response listener and keep the built-in HTTP 400 response.

```php
<?php

namespace App\OpenApi;

use Pelso\OpenAPIValidatorBundle\Action\BadRequestResponseErrorAction;
use Pelso\OpenAPIValidatorBundle\Exceptions\ValidationErrorException;
use Symfony\Component\HttpKernel\Event\ControllerEvent;

final class MarkInvalidRequest extends BadRequestResponseErrorAction
{
    public function triggerAction(
        string $formattedErrorMessage,
        ValidationErrorException $exception,
        ControllerEvent $controllerEvent
    ): void {
        $controllerEvent->getRequest()->attributes->set('openapi_error', $formattedErrorMessage);
        parent::triggerAction($formattedErrorMessage, $exception, $controllerEvent);
    }
}
```

Override the service in `config/services.yaml`. This applies to every use of `bad_request_response`, including `#[DefaultValidator]` and the `public_api` profile above. Keep the existing action references.

```yaml
services:
  pelso.openapi_validator_bundle.error_action.bad_request_response:
    class: App\OpenApi\MarkInvalidRequest
```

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

Override the default formatter in `config/services.yaml`. All actions using the default formatter receive this message, including the response and logging actions in the `public_api` profile.

```yaml
services:
  pelso.openapi_validator_bundle.validation_error_message_formatter.default:
    class: App\OpenApi\PublicErrorFormatter
```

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
