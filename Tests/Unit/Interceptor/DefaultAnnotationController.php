<?php

namespace Pelso\OpenAPIValidatorBundle\Tests\Unit\Interceptor;

use Pelso\OpenAPIValidatorBundle\Annotation\DefaultValidator;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;

/**
 * @DefaultValidator()
 */
class DefaultAnnotationController extends AbstractController
{
    public function defaultAction(): Response
    {
        return new Response();
    }
}
