<?php

declare(strict_types=1);

namespace App\Controller\Site;

use App\Controller\BaseController;
use App\Error\ErrorPage;
use App\Shared\Exception\NotFoundException;
use NeoPHP\Component\Http\Exception\HttpException;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Kernel\KernelManagerInterface;
use NeoPHP\Component\Routing\Attribute\Route;

class ErrorController extends BaseController
{
    #[Route('/_errors/{status}', name: 'error_preview', requirements: ['status' => '[45]\d{2}'], methods: ['GET'])]
    public function preview(Request $request, int $status): Response
    {
        if (!$this->get(KernelManagerInterface::class)->isDebug()) {
            throw new NotFoundException('error.not_found');
        }

        return $this->get(ErrorPage::class)->respond(new HttpException($status), $request);
    }
}
