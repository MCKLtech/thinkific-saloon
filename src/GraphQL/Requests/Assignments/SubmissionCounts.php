<?php

namespace WooNinja\ThinkificSaloon\GraphQL\Requests\Assignments;

use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Saloon\Traits\Body\HasJsonBody;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Assignments\AssignmentSubmissionCounts;

/**
 * Aggregate submission counts for the Site, split by review state.
 *
 * Query.site.assignmentSubmissionCounts(filter:) returns pending/reviewed/total.
 * The optional filter is forwarded as a variable; null when empty.
 */
final class SubmissionCounts extends Request implements HasBody
{
    use HasJsonBody;

    protected Method $method = Method::POST;

    public function __construct(
        private readonly array $filter = [],
    )
    {
    }

    public function resolveEndpoint(): string
    {
        return '';
    }

    public function createDtoFromResponse(Response $response): AssignmentSubmissionCounts
    {
        $counts = $response->json('data.site.assignmentSubmissionCounts') ?? [];

        return new AssignmentSubmissionCounts(
            pending: (int) ($counts['pending'] ?? 0),
            reviewed: (int) ($counts['reviewed'] ?? 0),
            total: (int) ($counts['total'] ?? 0),
        );
    }

    protected function defaultBody(): array
    {
        $filter = array_filter($this->filter, fn ($value) => ! is_null($value));

        return [
            'query' => '
        query ThinkificAssignmentSubmissionCounts($filter: AssignmentSubmissionFilter) {
  site {
    assignmentSubmissionCounts(filter: $filter) {
      pending
      reviewed
      total
    }
  }
}
',
            'variables' => [
                'filter' => empty($filter) ? null : $filter,
            ],
        ];
    }
}
