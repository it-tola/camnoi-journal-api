<?php

namespace App\Enums;

enum ArticleEventType: string
{
    case View = 'view';
    case Download = 'download';
}
