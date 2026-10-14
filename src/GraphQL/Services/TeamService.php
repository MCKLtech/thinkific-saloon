<?php

namespace WooNinja\ThinkificSaloon\GraphQL\Services;

use Saloon\PaginationPlugin\Paginator;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Team\TeamMember;
use WooNinja\ThinkificSaloon\GraphQL\Requests\Team\Member as MemberRequest;
use WooNinja\ThinkificSaloon\GraphQL\Requests\Team\Members;

class TeamService extends Resource
{
    /**
     * Fetch a single TeamMember by gid.
     *
     * @param string $gid
     * @return TeamMember|null
     */
    public function get(string $gid): ?TeamMember
    {
        return $this->connector
            ->send(new MemberRequest($gid))
            ->dto();
    }

    /**
     * Return the Site TeamMembers.
     *
     * @param int $per_page
     * @param array $filter
     * @param array $orderBy
     * @return Paginator
     */
    public function members(int $per_page = 50, array $filter = [], array $orderBy = []): Paginator
    {
        return (new Members($per_page, $filter, $orderBy))
            ->paginate($this->connector);
    }

    /**
     * Return the TeamMembers matching a query string.
     *
     * @param string $query
     * @param int $per_page
     * @param array $orderBy
     * @return Paginator
     */
    public function search(string $query, int $per_page = 50, array $orderBy = []): Paginator
    {
        return $this->members($per_page, ['query' => $query], $orderBy);
    }
}
