<?php

namespace WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\CustomRoles;

use Carbon\Carbon;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Users\User;

final class CustomRoleUser
{
    public function __construct(
        public ?User   $user = null,
        public ?Carbon $assigned_at = null,
        public array   $all_resource_types = [],
        public array   $resource_scopes = [],
    ) {
    }
}
