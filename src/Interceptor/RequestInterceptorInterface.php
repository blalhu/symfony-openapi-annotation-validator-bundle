<?php

namespace Pelso\OpenAPIValidatorBundle\Interceptor;

use Symfony\Component\HttpKernel\Event\ControllerEvent;

interface RequestInterceptorInterface
{
    public function onKernelController(ControllerEvent $ControllerEvent);
}
