<?php

namespace App\Enums;

enum SessionType: string
{
    case Ceremony = 'ceremony';
    case Keynote = 'keynote';
    case Session = 'session';
    case Workshop = 'workshop';
    case Panel = 'panel';
}
