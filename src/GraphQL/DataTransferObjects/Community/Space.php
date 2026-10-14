<?php

namespace WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Community;

final class Space
{
    public function __construct(
        public string  $id,
        public ?string $name = null,
        public ?string $description = null,
        public ?bool   $isPrivate = null,
        public bool    $readOnly = false,
        public ?string $iconName = null,
    )
    {
    }
}
