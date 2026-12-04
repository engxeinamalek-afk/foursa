<?php

namespace App\Enums;

enum JobApplicationStatus:string
{
    case Applied = 'applied';
    case InReview = 'in_review';
    case Rejected = 'rejected';
    case Accepted = 'accepted';
    case Interview = 'interview';
    case Withdrawn = 'withdrawn';
}
