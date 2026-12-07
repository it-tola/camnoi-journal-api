<?php

namespace App\Enums;

enum CommitteeGroup: string
{
    case Speakers = 'speakers';
    case Chairs = 'chairs';
    case Program = 'program';
}
