# Changelog

## 1.0.0

Initial release for Symfony `5.4.*`. Requires PHP 7.2.5 or later.

### Request validation

- Enable validation on controller classes or methods with Doctrine annotations. The bundle checks incoming requests against an OpenAPI 3.0.x definition before the controller runs.
- Load JSON or YAML definitions from files, or supply a custom provider. Use named profiles to share a provider and error actions across endpoints.
- Use `@DefaultValidator` to log validation failures and return HTTP 400 with an `application/problem+json` response. You can also configure actions to throw an exception or attach the error message to the incoming request.

### Controller annotations

Apply `@DefaultValidator`, `@Validator` or `@ValidatorProfile` to a controller class or action. The bundle reads these docblocks using Doctrine Annotations.
