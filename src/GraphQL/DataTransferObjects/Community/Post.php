<?php

namespace WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Community;

use Carbon\Carbon;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Users\User;

final class Post
{
    public function __construct(
        public string  $id,
        public ?string $title = null,
        public ?string $content = null,
        public ?string $type = null,
        public int     $depth = 0,
        public int     $replyCount = 0,
        public ?User   $author = null,
        public ?Carbon $createdAt = null,
        public ?Carbon $updatedAt = null,
        public ?Carbon $editedAt = null,
        public ?Carbon $lastInteractionAt = null,
        public ?Carbon $pinnedAt = null,
        /** @var Attachment[] */
        public array   $attachments = [],
        /** @var Post[] */
        public array   $replies = [],
        public bool    $hasMoreReplies = false,
        public ?string $repliesEndCursor = null,
    )
    {
    }
}
