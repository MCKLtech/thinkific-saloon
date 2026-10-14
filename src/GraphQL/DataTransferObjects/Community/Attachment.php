<?php

namespace WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Community;

final class Attachment
{
    public function __construct(
        public string  $id,
        public ?string $name = null,
        public ?string $url = null,
        public ?string $altText = null,
        public ?int    $rawSize = null,
        public ?string $type = null,
    )
    {
    }
}
