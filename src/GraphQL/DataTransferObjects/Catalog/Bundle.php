<?php

namespace WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Catalog;

final class Bundle
{
    public function __construct(
        public string $id,
        public string $name,
        public string $slug,
        public bool   $enforcedOrder = false,
    )
    {
    }
}
