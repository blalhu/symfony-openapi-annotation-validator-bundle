<?php

namespace Pelso\OpenAPIValidatorBundle\Tests\Unit\Interceptor;

use Pelso\OpenAPIValidatorBundle\Annotation\Validator;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;

/**
 * @Validator(
 *     providerName="class",
 *     errorActions={
 *         "@pelso.openapi_validator_bundle.error_action.log"
 *     }
 * )
 */
class ClassAndMethodAnnotationController extends AbstractController
{
    /**
     * @Validator(
     *     providerName="method",
     *     errorActions={
     *         "@pelso.openapi_validator_bundle.error_action.log"
     *     }
     * )
     * @return Response
     */
    public function defaultAction(): Response
    {
        return new Response();
    }
}
