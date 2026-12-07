<?php

namespace App\Enums;

enum ArticleType: string
{
    case ResearchArticle = 'research_article';
    case ReviewArticle = 'review_article';
    case CaseStudy = 'case_study';
    case ShortCommunication = 'short_communication';

    public function label(): string
    {
        return match ($this) {
            self::ResearchArticle => 'Research article',
            self::ReviewArticle => 'Review article',
            self::CaseStudy => 'Case study',
            self::ShortCommunication => 'Short communication',
        };
    }
}
