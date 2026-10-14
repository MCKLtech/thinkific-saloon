<?php

namespace WooNinja\ThinkificSaloon\DataTransferObjects\Collections;

final class CreateCollection
{
    public function __construct(
        public string $name,
        public ?string $description = null,
        public ?string $slug = null,
    ) {
    }
}
