<?php

namespace WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Courses;

final class Course
{
    public function __construct(
        public int    $id,
        public string $title,
        public string $name,
        public string $slug,
        public ?bool   $allowDownloads = null,
        public ?string $customLogo = null,
        public ?int    $logoSize = null,
        public ?bool   $presentationCompletionRequired = null,
        public ?string $headerFont = null
    )
    {
    }

}