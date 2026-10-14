<?php

namespace WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\CustomRoles;

use Carbon\Carbon;

final class CustomRole
{
    public function __construct(
        public string  $id,
        public string  $name,
        public string  $slug,
        public ?string $description = null,
        public array   $permissions = [],
        public int     $assigned_user_count = 0,
        public ?Carbon $created_at = null,
        public ?Carbon $updated_at = null,
    ) {
    }
}
