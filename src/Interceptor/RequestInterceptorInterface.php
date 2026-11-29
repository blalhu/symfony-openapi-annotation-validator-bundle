<?php

namespace Pelso\OpenAPIValidatorBundle\Interceptor;

use Symfony\Component\HttpKernel\Event\ControllerEvent;

interface RequestInterceptorInterface
{
    /**
     * @return void
     */
    public function onKernelController(ControllerEvent $ControllerEvent);
}
