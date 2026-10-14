<?php

namespace WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Assignments\Enums;

enum SubmissionFeedbackEmailContext: string
{
    case BULK_REVIEW = 'BULK_REVIEW';
    case EMAIL_LEARNER = 'EMAIL_LEARNER';
    case REVIEW = 'REVIEW';
}
