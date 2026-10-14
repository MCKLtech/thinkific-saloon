<?php

namespace WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Assignments;

final class SubmissionFile
{
    public function __construct(
        public ?string $name = null,
        public ?int    $rawSize = null,
        public ?string $size = null,
        public ?string $type = null,
        public ?string $url = null,
    )
    {
    }
}
