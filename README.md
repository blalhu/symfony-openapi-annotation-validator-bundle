[![Codacy Badge](https://app.codacy.com/project/badge/Grade/8333976cb88b49268ceee334bbedde4e)](https://app.codacy.com/gh/blalhu/symfony-openapi-annotation-validator-bundle/dashboard?utm_source=gh&utm_medium=referral&utm_content=&utm_campaign=Badge_grade)
[![Quality gate status](https://sonarcloud.io/api/project_badges/measure?project=blalhu_symfony-openapi-annotation-validator-bundle&metric=alert_status)](https://sonarcloud.io/summary/new_code?id=blalhu_symfony-openapi-annotation-validator-bundle)
[![SymfonyInsight](https://insight.symfony.com/projects/c80b068e-b511-464b-b69a-4346bf4e5f54/mini.svg)](https://insight.symfony.com/projects/c80b068e-b511-464b-b69a-4346bf4e5f54)


Installation
============

Step 1: Download the Bundle
---------------------------

Open a command console, enter your project directory and execute the
following command to download the latest stable version of this bundle:

```console
$ composer require <package-name> "~1"
```

This command requires you to have Composer installed globally, as explained
in the [installation chapter](https://getcomposer.org/doc/00-intro.md)
of the Composer documentation.

Step 2: Enable the Bundle
-------------------------

Then, enable the bundle by adding it to the list of registered bundles
in the `app/AppKernel.php` file of your project:

```php
<?php
// app/AppKernel.php

// ...
class AppKernel extends Kernel
{
    public function registerBundles()
    {
        $bundles = array(
            // ...
            new <vendor>\<bundle-name>\<bundle-long-name>(),
        );

        // ...
    }

    // ...
}
```
