<?php

namespace Pelso\OpenAPIValidatorBundle\Tests\Integration\TestApp\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Pelso\OpenAPIValidatorBundle\Annotation\ValidatorProfile;

class ProfileAnnotationController
{
    /**
     * @return Response
     */
    #[ValidatorProfile('testProfileName')]
    public function postAction(): Response
    {
        return new JsonResponse();
    }
}
