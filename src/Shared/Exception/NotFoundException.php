<?php

namespace App\Shared\Exception;

use App\Shared\Exception\AppException;

class NotFoundException extends AppException
{
    protected const STATUS_CODE = 404;
}