<?php

namespace App\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\CLIRequest;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

abstract class BaseController extends Controller
{
    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);

        if (! is_cli() && ! headers_sent()) {
            header_remove('X-Powered-By');
        }

        // Security defense-in-depth headers complementing CI4 SecureHeaders filter
        if (! is_cli()) {
            $response->setHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
            $response->setHeader('Permissions-Policy', 'camera=(self), microphone=(), geolocation=()');
        }
    }
}
