<?php

namespace WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Community;

final class Community
{
    public function __construct(
        public string  $id,
        public string  $name,
        public string  $slug,
        public ?string $description = null,
        public ?bool   $published = null,
        public ?string $accessType = null,
        public ?string $primaryColor = null,
        public ?string $font = null,
    )
    {
    }
}
