<?php

namespace App\Enums;

enum UserRole: string
{
    case Researcher = 'researcher';
    case Reviewer = 'reviewer';
    case Editor = 'editor';
    case Admin = 'admin';
}
