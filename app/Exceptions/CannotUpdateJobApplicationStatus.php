<?php

namespace App\Exceptions;

use Exception;

class CannotUpdateJobApplicationStatus extends BaseException
{
    protected int $statusCode = 409;
}
