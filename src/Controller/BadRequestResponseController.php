<?php

namespace Pelso\OpenAPIValidatorBundle\Controller;

use Pelso\OpenAPIValidatorBundle\Exceptions\ValidationErrorException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class BadRequestResponseController extends AbstractController
{
    public function badRequestAction(
        ValidationErrorException $exception,
        string $formattedErrorMessage
    ): Response {
        return new JsonResponse(
            [
                'type' => 'about:blank',
                'title' => 'Bad Request',
                'status' => Response::HTTP_BAD_REQUEST,
                'detail' => $formattedErrorMessage,
            ],
            Response::HTTP_BAD_REQUEST,
            [
                'Content-Type' => 'application/problem+json'
            ]
        );
    }
}
