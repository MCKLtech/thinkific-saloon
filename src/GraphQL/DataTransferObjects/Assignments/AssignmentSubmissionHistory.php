<?php

namespace WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Assignments;

use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Users\User;

final class AssignmentSubmissionHistory
{
    public function __construct(
        public int      $previousSubmissionCount = 0,
        public ?string  $assignmentTitle = null,
        public ?string  $chapterName = null,
        public ?string  $courseName = null,
        public ?User    $user = null,
        public ?CurrentSubmission $currentSubmission = null,
        /** @var SubmissionVersion[] */
        public array    $submissions = [],
    )
    {
    }
}
