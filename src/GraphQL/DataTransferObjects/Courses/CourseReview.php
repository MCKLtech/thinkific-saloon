<?php

namespace WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Courses;

use Carbon\Carbon;

final class CourseReview
{
    public function __construct(
        public string  $id,
        public int     $rating,
        public ?string $title = null,
        public ?string $comment = null,
        public ?Carbon $createdAt = null,
    )
    {
    }
}
