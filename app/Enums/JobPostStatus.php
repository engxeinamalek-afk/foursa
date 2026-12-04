<?php

namespace App\Enums;

enum JobPostStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
    case Closed = 'closed';
    case Expired = 'expired';
}
