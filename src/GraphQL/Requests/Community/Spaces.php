<?php

namespace WooNinja\ThinkificSaloon\GraphQL\Requests\Community;

use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Connector;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Saloon\PaginationPlugin\Contracts\HasRequestPagination;
use Saloon\PaginationPlugin\Contracts\Paginatable;
use Saloon\PaginationPlugin\Paginator;
use Saloon\Traits\Body\HasJsonBody;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Community\Space;
use WooNinja\ThinkificSaloon\GraphQL\Requests\Community\Concerns\MapsPosts;

/**
 * List the spaces belonging to a community.
 */
final class Spaces extends Request implements HasBody, HasRequestPagination, Paginatable
{
    use HasJsonBody;
    use MapsPosts;

    protected Method $method = Method::POST;

    public function __construct(
        private readonly string $community_id,
        private readonly int    $per_page = 25,
    )
    {
    }

    public function resolveEndpoint(): string
    {
        return '';
    }

    public function createDtoFromResponse(Response $response): array
    {
        $nodes = $response->json('data.community.spaces.nodes') ?? [];

        return array_map(fn (array $space): Space => new Space(
            id: (string) $space['id'],
            name: $space['name'] ?? null,
            description: $space['description'] ?? null,
            isPrivate: $space['isPrivate'] ?? null,
            readOnly: $space['readOnly'] ?? false,
            iconName: $space['iconName'] ?? null,
        ), $nodes);
    }

    protected function defaultBody(): array
    {
        return [
            'query' => 'query CommunitySpaces($communityId: ID, $first: Int, $after: String) {
  community(id: $communityId) {
    spaces(first: $first, after: $after) {
      pageInfo {
        endCursor
        hasNextPage
        hasPreviousPage
        startCursor
      }
      nodes {
        id
        name
        description
        isPrivate
        readOnly
        iconName
      }
    }
  }
}',
            'variables' => [
                'communityId' => $this->community_id,
                'first' => $this->per_page,
                'after' => $this->after,
            ],
        ];
    }

    public function paginate(Connector $connector): Paginator
    {
        return $this->cursorPaginate($connector, 'data.community.spaces');
    }
}
