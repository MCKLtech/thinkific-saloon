<?php

namespace WooNinja\ThinkificSaloon\GraphQL\Requests\Assignments;

use Carbon\Carbon;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Saloon\Traits\Body\HasJsonBody;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Assignments\CurrentSubmission;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Assignments\SubmissionFile;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Assignments\UpdateAssignment;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Users\User;
use WooNinja\ThinkificSaloon\GraphQL\Exceptions\AssignmentSubmissionException;

/**
 * Approve or reject an AssignmentSubmission.
 *
 * The mutation takes the AssignmentSubmission id. An optional feedback message
 * is emailed to the learner; it is not stored on the submission. Thinkific's
 * API cannot attach a graded file back to a submission.
 */
final class Update extends Request implements HasBody
{
    use HasJsonBody;

    protected Method $method = Method::POST;

    public function __construct(
        private readonly UpdateAssignment $updateAssignment
    )
    {
    }

    public function resolveEndpoint(): string
    {
        return "";
    }

    protected function defaultBody(): array
    {
        $input = [
            'submissionId' => (string) $this->updateAssignment->submission_id,
            'status' => $this->updateAssignment->status->value,
        ];

        $message = $this->updateAssignment->message;

        if (is_string($message) && $message !== '') {
            $input['message'] = $message;
        }

        return [
            'query' => 'mutation UpdateAssignmentSubmissionStatus($input: UpdateAssignmentSubmissionStatusInput!) {
  updateAssignmentSubmissionStatus(input: $input) {
    submission {
      id
      status
      createdAt
      updatedAt
      reviewedAt
      previousSubmissionCount
      file {
        name
        rawSize
        size
        type
        url
      }
      reviewer {
        id
        gid
        email
        firstName
        lastName
      }
    }
    userErrors {
      code
      message
    }
  }
}',
            'variables' => [
                'input' => $input,
            ]
        ];
    }

    public function createDtoFromResponse(Response $response): CurrentSubmission
    {
        $data = $response->json('data.updateAssignmentSubmissionStatus') ?? [];

        $userErrors = is_array($data['userErrors'] ?? null)
            ? array_values(array_filter($data['userErrors'], 'is_array'))
            : [];

        $submission = isset($data['submission']) && is_array($data['submission'])
            ? $this->mapCurrentSubmission($data['submission'])
            : null;

        if ($userErrors !== []) {
            throw new AssignmentSubmissionException($userErrors, $submission);
        }

        if ($submission === null) {
            // No userErrors: the exception's default message explains the empty payload.
            throw new AssignmentSubmissionException([]);
        }

        return $submission;
    }

    private function mapCurrentSubmission(array $node): CurrentSubmission
    {
        return new CurrentSubmission(
            id: $node['id'],
            status: $node['status'] ?? null,
            createdAt: isset($node['createdAt']) ? Carbon::parse($node['createdAt']) : null,
            updatedAt: isset($node['updatedAt']) ? Carbon::parse($node['updatedAt']) : null,
            reviewedAt: isset($node['reviewedAt']) ? Carbon::parse($node['reviewedAt']) : null,
            previousSubmissionCount: (int) ($node['previousSubmissionCount'] ?? 0),
            file: isset($node['file']) ? $this->mapFile($node['file']) : null,
            reviewer: isset($node['reviewer']) ? $this->mapUser($node['reviewer']) : null,
        );
    }

    private function mapFile(array $node): SubmissionFile
    {
        return new SubmissionFile(
            name: $node['name'] ?? null,
            rawSize: isset($node['rawSize']) ? (int) $node['rawSize'] : null,
            size: $node['size'] ?? null,
            type: $node['type'] ?? null,
            url: $node['url'] ?? null,
        );
    }

    private function mapUser(array $node): User
    {
        return new User(
            id: $node['id'],
            email: $node['email'] ?? null,
            gid: $node['gid'] ?? null,
            first_name: $node['firstName'] ?? null,
            last_name: $node['lastName'] ?? null,
            has_admin_role: $node['hasAdminRole'] ?? null,
            custom_profile_fields: $node['customProfileFields'] ?? null,
        );
    }
}
