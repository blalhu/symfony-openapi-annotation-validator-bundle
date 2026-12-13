# Changelog

## 3.0.0

Initial release for Symfony `^7.4`. Requires PHP 8.2 or later.

### Request validation

- Enable validation on controller classes or methods with native PHP attributes. The bundle checks incoming requests against an OpenAPI 3.0.x definition before the controller runs.
- Load JSON or YAML definitions from files, or supply a custom provider. Use named profiles to share a provider and error actions across endpoints.
- Use `#[DefaultValidator]` to log validation failures and return HTTP 400 with an `application/problem+json` response. You can also configure actions to throw an exception or attach the error message to the incoming request.

### Upgrading from 2.x

- Upgrade Symfony from 6.4 to 7.4 and PHP from 8.1 to at least 8.2. Existing validator attributes and profile configuration carry over unchanged.
- If you override `BundleConfiguration::getConfigTreeBuilder()`, declare the `TreeBuilder` return type required by Symfony 7.4.
