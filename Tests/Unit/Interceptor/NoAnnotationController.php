<?php

namespace Pelso\OpenAPIValidatorBundle\Tests\Unit\Interceptor;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;

class NoAnnotationController extends AbstractController
{
    public function defaultAction(): Response
    {
        return new Response();
    }
}
