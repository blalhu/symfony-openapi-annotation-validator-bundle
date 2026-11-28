<?php

namespace Pelso\OpenAPIValidatorBundle\Tests\Integration\TestApp\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Pelso\OpenAPIValidatorBundle\Annotation\DefaultValidator;

class DefaultMethodAnnotationController
{
    /**
     * @DefaultValidator
     *
     * @return Response
     */
    public function postAction(): Response
    {
        return new JsonResponse();
    }
}
