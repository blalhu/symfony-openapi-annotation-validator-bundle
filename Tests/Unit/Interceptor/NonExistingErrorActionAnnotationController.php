<?php

namespace Pelso\OpenAPIValidatorBundle\Tests\Unit\Interceptor;

use Pelso\OpenAPIValidatorBundle\Annotation\Validator;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;

/**
 * @Validator(
 *     providerName="default",
 *     errorActions={
 *         "@non-existing"
 *     }
 * )
 */
class NonExistingErrorActionAnnotationController extends AbstractController
{
    public function defaultAction(): Response
    {
        return new Response();
    }
}
