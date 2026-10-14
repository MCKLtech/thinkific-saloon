<?php

namespace WooNinja\ThinkificSaloon\GraphQL\Requests\Groups;

use Carbon\Carbon;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Saloon\Traits\Body\HasJsonBody;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Groups\Group as GroupDto;

/**
 * Fetch a single Group by id.
 */
final class Group extends Request implements HasBody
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

    public function createDtoFromResponse(Response $response): GroupDto
    {
        $group = $response->json('data.group') ?? [];

        return new GroupDto(
            created_at: Carbon::parse($group['createdAt'] ?? null),
            id: (int) ($group['id'] ?? 0),
            name: (string) ($group['name'] ?? ''),
        );
    }

    protected function defaultBody(): array
    {
        return [
            'query' => 'query GroupById($id: ID!) {
  group(id: $id) {
    id
    name
    createdAt
  }
}',
            'variables' => [
                'id' => $this->id,
            ],
        ];
    }
}
