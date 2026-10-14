<?php

namespace WooNinja\ThinkificSaloon\GraphQL\Requests\Team;

use Carbon\Carbon;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Saloon\Traits\Body\HasJsonBody;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Team\TeamMember;

/**
 * Fetch a single Site TeamMember by gid.
 */
final class Member extends Request implements HasBody
{
    use HasJsonBody;

    protected Method $method = Method::POST;

    public function __construct(
        private readonly string $gid,
    ) {
    }

    public function resolveEndpoint(): string
    {
        return '';
    }

    public function createDtoFromResponse(Response $response): ?TeamMember
    {
        $member = $response->json('data.site.teamMember');

        if (empty($member)) {
            return null;
        }

        return new TeamMember(
            gid: (string) ($member['gid'] ?? ''),
            full_name: (string) ($member['fullName'] ?? ''),
            email: (string) ($member['email'] ?? ''),
            first_name: $member['firstName'] ?? null,
            last_name: $member['lastName'] ?? null,
            lifecycle_state: $member['lifecycleState'] ?? null,
            date_added: isset($member['dateAdded']) ? Carbon::parse($member['dateAdded']) : null,
            role_slugs: $member['roleSlugs'] ?? [],
            roles: $member['roles'] ?? [],
        );
    }

    protected function defaultBody(): array
    {
        return [
            'query' => 'query TeamMemberByGid($gid: ID) {
  site {
    teamMember(gid: $gid) {
      gid
      fullName
      email
      firstName
      lastName
      lifecycleState
      dateAdded
      roleSlugs
      roles
    }
  }
}',
            'variables' => [
                'gid' => $this->gid,
            ],
        ];
    }
}
