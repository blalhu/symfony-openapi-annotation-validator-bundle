Contributing
============

Reporting Security Vulnerabilities
----------------------------------

Follow the [security policy](SECURITY.md) to report a suspected vulnerability privately.

Reporting Bugs and Requesting Features
--------------------------------------

Open a GitHub issue before starting substantial work so we can agree on the scope.

- **Bug reports:** Include your PHP, Symfony, and bundle versions, minimal steps to reproduce the bug, and what you expected to happen versus what happened.
- **Feature requests:** Describe the problem you want to solve and give a concrete use case.

For typos and small documentation fixes, feel free to open a pull request directly.

Setting Up the Development Environment
--------------------------------------

Use the PHP version tested in [CI](.github/workflows/ci.yaml) for your branch (PHP 7.2.5 or later in the 7.2 series on this branch). From the repository root, run:

```shell
composer install
```

To install dependencies with Docker, run:

```shell
docker run -it --user=root --volume ./:/home/app/docroot pelso/php-dev-xdebug:7.2 composer install
```

For optional manual testing in a Symfony app, use the [dev-env repository](https://github.com/blalhu/dev-env__symfony-openapi-annotation-validator-bundle).

Coding Standards
----------------

Follow PSR-12 in `src` and `Tests`. Use `=== false` for negative boolean checks and PHPDoc for types PHP 7.2 cannot express, such as array element types.

Address findings introduced by your changes in Codacy, SonarCloud, and SymfonyInsight. The README links to Codacy and SymfonyInsight.

Use PHP_CodeSniffer to check PSR-12 compliance and PHPCBF to apply fixes.

```shell
vendor/bin/phpcs --standard=PSR12 src Tests
vendor/bin/phpcbf --standard=PSR12 src Tests
```

To run these commands with Docker:

```shell
docker run -it --user=root --volume ./:/home/app/docroot pelso/php-dev-xdebug:7.2 vendor/bin/phpcs --standard=PSR12 src Tests
docker run -it --user=root --volume ./:/home/app/docroot pelso/php-dev-xdebug:7.2 vendor/bin/phpcbf --standard=PSR12 src Tests
```

Running Tests
-------------

From the repository root, run the unit suite (`Tests/Unit`) and the Symfony integration suite (`Tests/Integration`).

```shell
./vendor/bin/phpunit --testsuite unit --testdox
./vendor/bin/phpunit --testsuite integration --testdox
```

To run both suites with Docker:

```shell
docker run -it --user=root --volume ./:/home/app/docroot pelso/php-dev-xdebug:7.2 ./vendor/bin/phpunit --testsuite unit --testdox
docker run -it --user=root --volume ./:/home/app/docroot pelso/php-dev-xdebug:7.2 ./vendor/bin/phpunit --testsuite integration --testdox
```

### Code Coverage

CI checks that the PHPUnit unit suite alone achieves 100% line coverage of `src`. To inspect coverage locally, generate separate HTML reports for the two suites.

```shell
XDEBUG_MODE=coverage ./vendor/bin/phpunit --testsuite unit --coverage-html test_artifacts/Unit/coverage
XDEBUG_MODE=coverage ./vendor/bin/phpunit --testsuite integration --coverage-html test_artifacts/Integration/coverage
```

To run either command in Docker:

```shell
docker run -it --user=root --volume ./:/home/app/docroot -e XDEBUG_MODE=coverage pelso/php-dev-xdebug:7.2 ./vendor/bin/phpunit --testsuite unit --coverage-html test_artifacts/Unit/coverage
docker run -it --user=root --volume ./:/home/app/docroot -e XDEBUG_MODE=coverage pelso/php-dev-xdebug:7.2 ./vendor/bin/phpunit --testsuite integration --coverage-html test_artifacts/Integration/coverage
```

Commit Messages
---------------

Use a single line with no body. Follow [Conventional Commits](https://www.conventionalcommits.org/en/v1.0.0/#specification) and prepend the issue number when applicable.

`#1 feat: initiate project`

Release Tags
------------

Use Semantic Versioning without a leading `v` in Git tags. For example, tag a release candidate as `1.0.0-rc.1` and the stable release as `1.0.0`. See the [compatibility table](README.md#requirements-and-compatibility) for the bundle major version assigned to each Symfony line.

Tag a commit from `5.4` only after CI passes for that exact commit. Push one tag at a time. GitHub reruns CI for the tag. Once the package is registered and the GitHub hook is enabled, Packagist indexes the tag independently and may publish it before that run finishes.

Submitting Pull Requests
------------------------

Keep each pull request focused on one change. Summarize what changed and why, link the related issue when applicable, and include the results of your tests and checks.

The maintainer reviews every pull request before merging. Reviews happen as time permits.
