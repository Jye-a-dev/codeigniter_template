<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Common\Exceptions\AppException;
use CodeIgniter\API\ResponseTrait;
use CodeIgniter\Controller;
use CodeIgniter\HTTP\CLIRequest;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

/**
 * BaseController provides shared request/response helpers for feature controllers.
 */
abstract class BaseController extends Controller
{
    use ResponseTrait;

    /**
     * @param CLIRequest|IncomingRequest $request
     */
    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger): void
    {
        parent::initController($request, $response, $logger);
    }

    protected function incomingRequest(): IncomingRequest
    {
        if (! $this->request instanceof IncomingRequest) {
            throw new AppException('HTTP request context is required', 400);
        }

        return $this->request;
    }
}
