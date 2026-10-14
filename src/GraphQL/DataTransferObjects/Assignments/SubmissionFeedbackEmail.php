<?php

namespace WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Assignments;

use Carbon\Carbon;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Assignments\Enums\SubmissionFeedbackEmailContext;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Users\User;

final class SubmissionFeedbackEmail
{
    public function __construct(
        public string                           $id,
        public ?string                          $subject = null,
        public ?string                          $snippet = null,
        public ?string                          $bodyHtml = null,
        public ?SubmissionFeedbackEmailContext  $context = null,
        public ?string                          $emailDeliveryInstanceId = null,
        public ?Carbon                          $sentAt = null,
        public ?User                            $sender = null,
    )
    {
    }
}
