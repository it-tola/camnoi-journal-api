<?php

namespace App\Enums;

enum FileKind: string
{
    case Manuscript = 'manuscript';
    case Supplementary = 'supplementary';
    case CameraReady = 'camera_ready';
}
