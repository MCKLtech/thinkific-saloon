<?php

namespace WooNinja\ThinkificSaloon\GraphQL\Requests\Community;

use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Saloon\Traits\Body\HasJsonBody;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Community\Community as CommunityDto;

/**
 * Fetch a single Community by id.
 */
final class Community extends Request implements HasBody
{
    use HasJsonBody;

    protected Method $method = Method::POST;

    public function __construct(
        private readonly string $id,
    )
    {
    }

    public function resolveEndpoint(): string
    {
        return '';
    }

    public function createDtoFromResponse(Response $response): CommunityDto
    {
        $community = $response->json('data.community') ?? [];

        return new CommunityDto(
            id: (string) $community['id'],
            name: (string) $community['name'],
            slug: (string) $community['slug'],
            description: $community['description'] ?? null,
            published: $community['published'] ?? null,
            accessType: $community['accessType'] ?? null,
            primaryColor: $community['primaryColor'] ?? null,
            font: $community['font'] ?? null,
        );
    }

    protected function defaultBody(): array
    {
        return [
            'query' => 'query CommunityById($id: ID!) {
  community(id: $id) {
    id
    name
    slug
    description
    published
    accessType
    primaryColor
    font
  }
}',
            'variables' => [
                'id' => $this->id,
            ],
        ];
    }
}
