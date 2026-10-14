<?php

namespace WooNinja\ThinkificSaloon\GraphQL\Requests\Courses;

use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Saloon\Traits\Body\HasJsonBody;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Courses\Course;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Products\Product;

final class CourseBySlug extends Request implements HasBody
{
    protected Method $method = Method::POST;

    use HasJsonBody;

    public function __construct(
        private readonly string $slug,
    )
    {
    }

    public function resolveEndpoint(): string
    {
        return '';
    }

    public function createDtoFromResponse(Response $response): Course
    {
        $course = $response->json('data.courseBySlug');

        return new Course(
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
        );
    }

    protected function defaultBody(): array
    {

        return [
            'query' => '
        query ThinkificCourseBySlug($slug: String!) {
  courseBySlug(slug: $slug) {
    id
    title
    name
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
}
',
            'variables' => [
                'slug' => $this->slug
            ]
        ];

    }
}
