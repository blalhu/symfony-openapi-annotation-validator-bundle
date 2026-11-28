<?php

namespace Pelso\OpenAPIValidatorBundle\Tests\Unit\Interceptor;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;

/**
 * @NotRegisteredValidatorAnnotation()
 */
class NonExistingAnnotationController extends AbstractController
{
    public function defaultAction(): Response
    {
        return new Response();
    }
}
