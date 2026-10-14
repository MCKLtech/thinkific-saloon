<?php

namespace WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Assignments;

use Carbon\Carbon;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Users\User;

final class SubmissionVersion
{
    public function __construct(
        public string   $id,
        public int      $attemptNumber = 0,
        public ?string  $status = null,
        public ?Carbon  $createdAt = null,
        public ?Carbon  $reviewedAt = null,
        public ?SubmissionFile $file = null,
        public ?User    $reviewer = null,
        /** @var SubmissionFeedbackEmail[] */
        public array    $emails = [],
    )
    {
    }
}
