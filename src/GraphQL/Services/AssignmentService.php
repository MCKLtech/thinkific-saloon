<?php

namespace WooNinja\ThinkificSaloon\GraphQL\Services;


use Saloon\PaginationPlugin\Paginator;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Assignments\AssignmentSubmissionHistory;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Assignments\UpdateAssignment;
use WooNinja\ThinkificSaloon\GraphQL\Requests\Assignments\Assignments;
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
    public function assignments(int $per_page = 50, array $filter = [], bool $latest_only = false): Paginator
    {
        $assignments = new Assignments($per_page, null, $filter, $latest_only);

        return $assignments->paginate($this->connector);

    }

    /**
     * Return list of user assignments
     *
     * @param int $user_id
     * @param int $per_page
     * @param bool $latest_only
     * @return Paginator
     */
    public function userAssignments(int $user_id, int $per_page = 50, bool $latest_only = false): Paginator
    {
        $assignments = new Assignments($per_page, $user_id, [], $latest_only);

        return $assignments->paginate($this->connector);

    }

    /**
     * Return the full submission history for a user's submission of an assignment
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

    public function update(UpdateAssignment $updateAssignment): void
    {
        $this->connector
            ->send(new Update($updateAssignment));
    }


}