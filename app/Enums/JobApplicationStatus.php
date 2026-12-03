<?php

namespace App\Enums;

enum JobApplicationStatus:string
{
    case Draft = 'draft';
    case Published = 'published';
    case Closed = 'closed';
    case Expired = 'expired';
}
