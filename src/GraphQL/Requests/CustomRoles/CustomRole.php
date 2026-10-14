<?php

namespace WooNinja\ThinkificSaloon\GraphQL\Requests\CustomRoles;

use Carbon\Carbon;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Saloon\Traits\Body\HasJsonBody;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\CustomRoles\CustomRole as CustomRoleDto;

/**
 * Fetch a single CustomRole by id.
 */
final class CustomRole extends Request implements HasBody
{
    use HasJsonBody;

    protected Method $method = Method::POST;

    public function __construct(
        private readonly string $id,
    ) {
    }

    public function resolveEndpoint(): string
    {
        return '';
    }

    public function createDtoFromResponse(Response $response): ?CustomRoleDto
    {
        $role = $response->json('data.site.customRole');

        if (empty($role)) {
            return null;
        }

        return new CustomRoleDto(
            id: (string) ($role['id'] ?? ''),
            name: (string) ($role['name'] ?? ''),
            slug: (string) ($role['slug'] ?? ''),
            description: $role['description'] ?? null,
            permissions: $role['permissions'] ?? [],
            assigned_user_count: (int) ($role['assignedUserCount'] ?? 0),
            created_at: isset($role['createdAt']) ? Carbon::parse($role['createdAt']) : null,
            updated_at: isset($role['updatedAt']) ? Carbon::parse($role['updatedAt']) : null,
        );
    }

    protected function defaultBody(): array
    {
        return [
            'query' => 'query CustomRoleById($id: ID!) {
  site {
    customRole(id: $id) {
      id
      name
      slug
      description
      permissions
      assignedUserCount
      createdAt
      updatedAt
    }
  }
}',
            'variables' => [
                'id' => $this->id,
            ],
        ];
    }
}
