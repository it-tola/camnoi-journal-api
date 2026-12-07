<?php

namespace App\Enums;

enum DateStatus: string
{
    case Completed = 'completed';
    case ClosingSoon = 'closing_soon';
    case Upcoming = 'upcoming';
}
