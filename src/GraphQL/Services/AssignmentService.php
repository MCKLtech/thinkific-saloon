<?php

namespace WooNinja\ThinkificSaloon\GraphQL\Services;


use Saloon\PaginationPlugin\Paginator;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Assignments\AssignmentSubmissionCounts;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Assignments\AssignmentSubmissionHistory;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Assignments\CurrentSubmission;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Assignments\UpdateAssignment;
use WooNinja\ThinkificSaloon\GraphQL\Exceptions\AssignmentSubmissionException;
use WooNinja\ThinkificSaloon\GraphQL\Requests\Assignments\Assignments;
use WooNinja\ThinkificSaloon\GraphQL\Requests\Assignments\SubmissionCounts;
use WooNinja\ThinkificSaloon\GraphQL\Requests\Assignments\SubmissionHistory;
use WooNinja\ThinkificSaloon\GraphQL\Requests\Assignments\Update;


class AssignmentService extends Resource
{
    /**
     * Return a list of all assignments
     *
     * @param int $per_page
     * @param array $filter
     * @param bool $latest_only
     * @return Paginator
     */
    public function assignments(int $per_page = 50, array $filter = [], bool $latest_only = false, array $orderBy = []): Paginator
    {
        $assignments = new Assignments($per_page, null, $filter, $latest_only, $orderBy);

        return $assignments->paginate($this->connector);

    }

    /**
     * Return list of user assignments
     *
     * @param int $user_id
     * @param int $per_page
     * @param bool $latest_only
     * @param array $course_ids
     * @param string|null $status
     * @return Paginator
     */
    public function userAssignments(int $user_id, int $per_page = 50, bool $latest_only = false, array $course_ids = [], ?string $status = null): Paginator
    {
        $filter = [];

        $course_ids = array_values(array_filter($course_ids, fn ($v) => ! is_null($v)));
        if (! empty($course_ids)) {
            $filter['courseIds'] = $course_ids;
        }

        if (! is_null($status)) {
            $filter['statuses'] = [$status];
        }

        $assignments = new Assignments($per_page, $user_id, $filter, $latest_only);

        return $assignments->paginate($this->connector);

    }

    /**
     * Return the assignment submissions scoped to a single course.
     *
     * @param string $course_id
     * @param int $per_page
     * @return Paginator
     */
    public function assignmentsForCourse(string $course_id, int $per_page = 50): Paginator
    {
        return $this->assignments($per_page, ['courseIds' => [$course_id]]);
    }

    /**
     * Return the assignment submissions still awaiting review.
     *
     * @param int $per_page
     * @return Paginator
     */
    public function pendingAssignments(int $per_page = 50): Paginator
    {
        return $this->assignments($per_page, ['statuses' => ['PENDING']]);
    }

    /**
     * Return the full submission history for a user's submission of an assignment
     *
     * Note the id forms, which differ from the rest of the SDK:
     *  - $assignment_id is the AssignmentContent id (the assignment's own id),
     *    NOT an AssignmentSubmission id.
     *  - $user_id is the NUMERIC user id (e.g. "217810363"), NOT the User gid.
     * Passing a gid here returns a server-side error.
     *
     * @param string $assignment_id
     * @param string $user_id
     * @return AssignmentSubmissionHistory
     */
    public function submissionHistory(string $assignment_id, string $user_id): AssignmentSubmissionHistory
    {
        return $this->connector
            ->send(new SubmissionHistory($assignment_id, $user_id))
            ->dtoOrFail();
    }

    /**
     * Approve or reject an assignment submission.
     *
     * The id on $updateAssignment is the AssignmentSubmission id, NOT the
     * AssignmentContent id used by submissionHistory().
     *
     * $updateAssignment->message is optional feedback emailed to the learner;
     * Thinkific does not store it on the submission. Thinkific's API also
     * cannot attach a graded file back to a submission — the only supported
     * way to return a file is to link to it in $message.
     *
     * @param UpdateAssignment $updateAssignment
     * @return CurrentSubmission The submission as returned by Thinkific
     * @throws AssignmentSubmissionException When Thinkific returns userErrors, or no submission
     */
    public function update(UpdateAssignment $updateAssignment): CurrentSubmission
    {
        return $this->connector
            ->send(new Update($updateAssignment))
            ->dtoOrFail();
    }

    /**
     * Return aggregate submission counts for the Site, split by review state.
     *
     * @param array $filter AssignmentSubmissionFilter forwarded as a variable
     * @return AssignmentSubmissionCounts
     */
    public function submissionCounts(array $filter = []): AssignmentSubmissionCounts
    {
        return $this->connector
            ->send(new SubmissionCounts($filter))
            ->dtoOrFail();
    }


}