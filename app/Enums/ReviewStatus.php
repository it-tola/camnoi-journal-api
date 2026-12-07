<?php

namespace App\Enums;

enum ReviewStatus: string
{
    case Invited = 'invited';
    case InProgress = 'in_progress';
    case Completed = 'completed';
    case Declined = 'declined';
}
