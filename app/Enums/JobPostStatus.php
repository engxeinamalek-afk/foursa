<?php

namespace App\Enums;

enum JobPostStatus: string
{
    case Applied = 'applied';
    case InReview = 'in_review';
    case Rejected = 'rejected';
    case Accepted = 'accepted';
    case Interview = 'interview';
    case Withdrawn = 'withdrawn';
}
