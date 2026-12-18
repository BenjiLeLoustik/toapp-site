<?php

namespace App\Shared\Exception;

use App\Shared\Exception\AppException;

class RuntimeException extends AppException
{
    protected const STATUS_CODE = 500;
}