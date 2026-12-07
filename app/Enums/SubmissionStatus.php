<?php

namespace App\Enums;

enum SubmissionStatus: string
{
    case Draft = 'draft';
    case Submitted = 'submitted';
    case Screening = 'screening';
    case UnderReview = 'under_review';
    case RevisionRequired = 'revision_required';
    case Accepted = 'accepted';
    case Rejected = 'rejected';
    case Published = 'published';
}
