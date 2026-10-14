<?php

namespace WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Assignments;

final class AssignmentSubmissionCounts
{
    public function __construct(
        public int $pending = 0,
        public int $reviewed = 0,
        public int $total = 0,
    )
    {
    }
}
