# Changelog

## 2.0.0

Initial release for Symfony `^6.4`. Requires PHP 8.1 or later.

### Request validation

- Enable validation on controller classes or methods with native PHP attributes. The bundle checks incoming requests against an OpenAPI 3.0.x definition before the controller runs.
- Load JSON or YAML definitions from files, or supply a custom provider. Use named profiles to share a provider and error actions across endpoints.
- Use `#[DefaultValidator]` to log validation failures and return HTTP 400 with an `application/problem+json` response. You can also configure actions to throw an exception or attach the error message to the incoming request.

### Upgrading from 1.x

- Replace Doctrine validator annotations with native PHP attributes. A docblock such as `@DefaultValidator` no longer enables validation. Use `#[DefaultValidator]` instead.
- Keep the existing imports under `Pelso\OpenAPIValidatorBundle\Annotation`. Custom validators must declare their attribute targets and accept arguments through their constructors.
- The bundle no longer requires `doctrine/annotations`. The League request validator dependency moves from `^0.22` to `^0.24`.

See the [migration guide](README.md#migrate-from-doctrine-annotations) for examples.
