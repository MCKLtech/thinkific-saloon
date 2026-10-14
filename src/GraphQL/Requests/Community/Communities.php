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
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Community\Community;
use WooNinja\ThinkificSaloon\GraphQL\Requests\Community\Concerns\MapsPosts;

/**
 * List a Site's communities (the only way to list them - there is no
 * top-level communities query).
 */
final class Communities extends Request implements HasBody, HasRequestPagination, Paginatable
{
    use HasJsonBody;
    use MapsPosts;

    protected Method $method = Method::POST;

    public function __construct(
        private readonly int $per_page = 25,
    )
    {
    }

    public function resolveEndpoint(): string
    {
        return '';
    }

    public function createDtoFromResponse(Response $response): array
    {
        $nodes = $response->json('data.site.communities.nodes') ?? [];

        return array_map(fn (array $community): Community => new Community(
            id: (string) $community['id'],
            name: (string) $community['name'],
            slug: (string) $community['slug'],
            description: $community['description'] ?? null,
            published: $community['published'] ?? null,
            accessType: $community['accessType'] ?? null,
            primaryColor: $community['primaryColor'] ?? null,
            font: $community['font'] ?? null,
        ), $nodes);
    }

    protected function defaultBody(): array
    {
        return [
            'query' => 'query SiteCommunities($first: Int, $after: String) {
  site {
    communities(first: $first, after: $after) {
      pageInfo {
        endCursor
        hasNextPage
        hasPreviousPage
        startCursor
      }
      nodes {
        id
        name
        slug
        description
        published
        accessType
        primaryColor
        font
      }
    }
  }
}',
            'variables' => [
                'first' => $this->per_page,
                'after' => $this->after,
            ],
        ];
    }

    public function paginate(Connector $connector): Paginator
    {
        return $this->cursorPaginate($connector, 'data.site.communities');
    }
}
