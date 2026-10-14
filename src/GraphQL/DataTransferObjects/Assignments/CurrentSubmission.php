<?php

namespace WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Assignments;

use Carbon\Carbon;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Users\User;

final class CurrentSubmission
{
    public function __construct(
        public string   $id,
        public ?string  $status = null,
        public ?Carbon  $createdAt = null,
        public ?Carbon  $updatedAt = null,
        public ?Carbon  $reviewedAt = null,
        public int      $previousSubmissionCount = 0,
        public ?SubmissionFile $file = null,
        public ?User    $reviewer = null,
    )
    {
    }
}
