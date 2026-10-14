<?php

namespace WooNinja\ThinkificSaloon\GraphQL\Requests\Community;

use Carbon\Carbon;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Saloon\Traits\Body\HasJsonBody;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Community\Community;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Community\CommunityUser as CommunityUserDto;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Users\User;

/**
 * Find a single CommunityUser by community user id, or by (community id + user
 * id). All arguments are optional and forwarded as null when not supplied.
 *
 * Unlike the list requests this selects the nested `community` object, so the
 * returned DTO carries it. createDtoFromResponse returns null when the
 * payload's communityUser is null (no match).
 */
final class CommunityUser extends Request implements HasBody
{
    use HasJsonBody;

    protected Method $method = Method::POST;

    public function __construct(
        private readonly ?string $community_id = null,
        private readonly ?string $id = null,
        private readonly ?string $user_id = null,
    )
    {
    }

    public function resolveEndpoint(): string
    {
        return '';
    }

    public function createDtoFromResponse(Response $response): ?CommunityUserDto
    {
        $node = $response->json('data.communityUser');

        if (empty($node)) {
            return null;
        }

        $community = $node['community'] ?? null;

        return new CommunityUserDto(
            id: (string) $node['id'],
            activatedAt: isset($node['activatedAt']) ? Carbon::parse($node['activatedAt']) : null,
            expiresAt: isset($node['expiresAt']) ? Carbon::parse($node['expiresAt']) : null,
            community: isset($community) ? new Community(
                id: (string) $community['id'],
                name: (string) $community['name'],
                slug: (string) $community['slug'],
            ) : null,
            user: isset($node['user']) ? new User(
                id: (int) $node['user']['id'],
                email: $node['user']['email'] ?? null,
                gid: $node['user']['gid'] ?? null,
                first_name: $node['user']['firstName'] ?? null,
                last_name: $node['user']['lastName'] ?? null,
            ) : null,
        );
    }

    protected function defaultBody(): array
    {
        return [
            'query' => 'query CommunityUserLookup($communityId: ID, $id: ID, $userId: ID) {
  communityUser(communityId: $communityId, id: $id, userId: $userId) {
    id
    activatedAt
    expiresAt
    community {
      id
      name
      slug
    }
    user {
      id
      gid
      email
      firstName
      lastName
    }
  }
}',
            'variables' => [
                'communityId' => $this->community_id,
                'id' => $this->id,
                'userId' => $this->user_id,
            ],
        ];
    }
}
