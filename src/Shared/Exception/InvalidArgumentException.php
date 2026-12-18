<?php

namespace App\Shared\Exception;

use App\Shared\Exception\AppException;

class InvalidArgumentException extends AppException
{
    protected const STATUS_CODE = 500;
}