<?php

namespace App\Shared\Exception;

use App\Shared\Exception\AppException;

class BadRequestException extends AppException
{
    protected const STATUS_CODE = 400;
}