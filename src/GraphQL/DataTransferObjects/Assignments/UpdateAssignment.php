<?php

namespace WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Assignments;

final class UpdateAssignment
{
    /**
     * @param string|int $submission_id The AssignmentSubmission id (not the AssignmentContent id).
     * @param Enums\AssignmentStatus $status The new review status.
     * @param string|null $message Optional feedback emailed to the learner. It is not stored on
     *                             the submission; omit (or pass null/'') to send no email.
     */
    public function __construct(
        public string|int             $submission_id,
        public Enums\AssignmentStatus $status,
        public ?string                $message = null,
    )
    {
    }
}
