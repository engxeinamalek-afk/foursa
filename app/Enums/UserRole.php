<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin= 'admin';
    case Owner= 'owner';
    case HR= 'hr';
    case Candidate= 'candidate';
}
