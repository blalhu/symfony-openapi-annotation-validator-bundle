# Changelog

## 4.0.0

Initial release for Symfony `^8.2`. Requires PHP 8.4 or later.

### Request validation

- Enable validation on controller classes or methods with native PHP attributes. The bundle checks incoming requests against an OpenAPI 3.0.x definition before the controller runs.
- Load JSON or YAML definitions from files, or supply a custom provider. Use named profiles to share a provider and error actions across endpoints.
- Use `#[DefaultValidator]` to log validation failures and return HTTP 400 with an `application/problem+json` response. You can also configure actions to throw an exception or attach the error message to the incoming request.

### Upgrading from 3.x

- Upgrade Symfony from 7.4 to 8.2 or a later 8.x release and use PHP 8.4 or later. Existing validator attributes and profile configuration carry over unchanged.
- If you override `PelsoOpenAPIValidatorBundleExtension::load()`, declare a `void` return type to match Symfony 8.

### PHP 8.4 compatibility

The constructors of `BadRequestResponseErrorAction` and `ResourceParseError` now explicitly allow `null` for their optional callable and previous exception. This removes PHP 8.4 deprecation notices without changing the defaults.
