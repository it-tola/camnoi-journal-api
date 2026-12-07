<?php

namespace App\Enums;

enum ManuscriptFileType: string
{
    case Manuscript = 'manuscript';
    case Figure = 'figure';
    case Supplement = 'supplement';
    case CameraReady = 'camera_ready';
}
