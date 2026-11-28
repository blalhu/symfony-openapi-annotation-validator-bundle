<?php

namespace Pelso\OpenAPIValidatorBundle\Tests\Unit\Interceptor;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Pelso\OpenAPIValidatorBundle\Annotation\ValidatorProfile;

class ProfileAnnotationController extends AbstractController
{
    /**
     * @ValidatorProfile(profileName = "v_profile_name")
     * */
    public function profileAnnotationAction(): Response
    {
        return new Response();
    }
}
