<?php

namespace App\Shared\Exception;

use App\Shared\Exception\AppException;

class AccessDeniedException extends AppException
{
    protected const STATUS_CODE = 403;
}