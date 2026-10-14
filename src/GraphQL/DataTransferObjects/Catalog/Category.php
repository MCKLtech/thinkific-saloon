<?php

namespace WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Catalog;

use Carbon\Carbon;

final class Category
{
    public function __construct(
        public string  $id,
        public string  $name,
        public string  $slug,
        public ?string $description = null,
        public int     $position = 0,
        public bool    $default = false,
        public ?string $imageUrl = null,
        public ?Carbon $createdAt = null,
        public ?Carbon $updatedAt = null,
    )
    {
    }
}
