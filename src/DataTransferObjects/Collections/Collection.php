<?php

namespace WooNinja\ThinkificSaloon\DataTransferObjects\Collections;

use Carbon\Carbon;

final class Collection
{
    public function __construct(
        public int $id,
        public string $name,
        public ?string $description,
        public ?string $slug,
        public Carbon $created_at,
        public array $product_ids,
        public bool $default,
    ) {
    }
}
