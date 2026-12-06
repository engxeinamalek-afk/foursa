<?php

namespace App\Exceptions;

use Exception;

class JobPostNonPuplished extends BaseException
{
    protected int $statusCode = 409;
}
