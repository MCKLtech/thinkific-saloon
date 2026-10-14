<?php

namespace WooNinja\ThinkificSaloon\GraphQL\Requests\Courses;

use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Connector;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Saloon\PaginationPlugin\Contracts\HasRequestPagination;
use Saloon\PaginationPlugin\Contracts\Paginatable;
use Saloon\PaginationPlugin\CursorPaginator;
use Saloon\PaginationPlugin\Paginator;
use Saloon\Traits\Body\HasJsonBody;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Courses\Course;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Products\Product;

final class Courses extends Request implements HasBody, HasRequestPagination, Paginatable
{
    protected Method $method = Method::POST;

    public ?string $after = null;

    use HasJsonBody;

    public function __construct(
        private readonly int $per_page = 100,
        private readonly array $filter = [],
    )
    {
    }

    public function resolveEndpoint(): string
    {
        return '';
    }

    public function createDtoFromResponse(Response $response): array
    {
        $nodes = $response->json('data.site.courses.nodes') ?? [];

        return array_map(fn($course) => new Course(
            id: $course['id'],
            title: $course['title'],
            name: $course['name'],
            slug: $course['slug'],
            allowDownloads: $course['allowDownloads'] ?? null,
            customLogo: $course['customLogo'] ?? null,
            logoSize: $course['logoSize'] ?? null,
            presentationCompletionRequired: $course['settings']['presentationCompletionRequired'] ?? null,
            headerFont: $course['branding']['headerFont'] ?? null,
            product: isset($course['product']) ? new Product(
                id: $course['product']['id'],
                productable_id: (string) ($course['product']['itemId'] ?? ''),
                status: $course['product']['status'],
                slug: $course['product']['slug'] ?? null,
                name: $course['product']['name'],
                productable_type: $course['product']['itemType'] ?? null,
            ) : null
        ), $nodes);
    }

    protected function defaultBody(): array
    {
        $filter = array_filter($this->filter, fn ($v) => ! is_null($v));

        return [
            'query' => '
        query ThinkificSiteCourses($first: Int, $after: String, $filter: CourseFilter) {
  site {
    courses(first: $first, after: $after, filter: $filter) {
      nodes {
        name
        id
        title
        slug
        allowDownloads
        customLogo
        logoSize
        branding {
          headerFont
        }
        settings {
          presentationCompletionRequired
        }
        product {
          id
          name
          slug
          status
          itemType
          itemId
        }
      }
      pageInfo {
        startCursor
        hasPreviousPage
        hasNextPage
        endCursor
      }
    }
  }
}
',
            'variables' => [
                'first' => $this->per_page,
                'after' => $this->after,
                'filter' => empty($filter) ? null : $filter
            ]
        ];

    }


    public function paginate(Connector $connector): Paginator
    {
        return new class(connector: $connector, request: $this) extends CursorPaginator {
            protected function getNextCursor(Response $response): int|string
            {
                return $response->json('data.site.courses.pageInfo.endCursor');
            }

            protected function isLastPage(Response $response): bool
            {
                return empty($response->json('data.site.courses.pageInfo.hasNextPage'));
            }

            protected function getPageItems(Response $response, Request $request): array
            {
                return $response->dto();
            }

            protected function applyPagination(Request $request): Request
            {
                if (is_null($this->currentResponse)) {
                    return $request;
                }

                $request->after = $this->getNextCursor($this->currentResponse);

                return $request;
            }
        };
    }
}