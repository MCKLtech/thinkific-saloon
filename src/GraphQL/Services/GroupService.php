<?php

namespace WooNinja\ThinkificSaloon\GraphQL\Services;

use Saloon\PaginationPlugin\Paginator;
use WooNinja\ThinkificSaloon\GraphQL\Requests\Groups\Groups;
use WooNinja\ThinkificSaloon\GraphQL\Requests\Groups\Users;

class GroupService extends Resource
{
    /**
     * Return the Users that are part of a given Group
     *
     * @param int $group_id
     * @param int $per_page
     * @return Paginator
     */
    public function users(int $group_id, int $per_page = 50): Paginator
    {
        $users = new Users($group_id, $per_page);

        return $users->paginate($this->connector);
    }

    /**
     * Return Thinkific Groups in the Site
     *
     * @param int $per_page
     * @param array $filter
     * @return Paginator
     */
    public function groups(int $per_page = 100, array $filter = []): Paginator
    {
        $groups = new Groups($per_page, $filter);

        return $groups->paginate($this->connector);
    }
}