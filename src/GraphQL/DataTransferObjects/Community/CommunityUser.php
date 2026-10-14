<?php

namespace WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Community;

use Carbon\Carbon;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Users\User;

final class CommunityUser
{
    public function __construct(
        public string     $id,
        public ?Carbon    $activatedAt = null,
        public ?Carbon    $expiresAt = null,
        public ?Community $community = null,
        public ?User      $user = null,
    )
    {
    }
}
