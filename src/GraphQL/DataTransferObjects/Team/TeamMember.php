<?php

namespace WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Team;

use Carbon\Carbon;

final class TeamMember
{
    public function __construct(
        public string  $gid,
        public string  $full_name,
        public string  $email,
        public ?string $first_name = null,
        public ?string $last_name = null,
        public ?string $lifecycle_state = null,
        public ?Carbon $date_added = null,
        public array   $role_slugs = [],
        public array   $roles = [],
    ) {
    }
}
