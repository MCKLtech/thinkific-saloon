<?php

namespace WooNinja\ThinkificSaloon\GraphQL\Services;

use Saloon\PaginationPlugin\Paginator;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\Groups\Group as GroupDto;
use WooNinja\ThinkificSaloon\GraphQL\Requests\Groups\Group as GroupRequest;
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
     * @param array $orderBy
     * @param string|null $permission
     * @return Paginator
     */
    public function groups(int $per_page = 100, array $filter = [], array $orderBy = [], ?string $permission = null): Paginator
    {
        $groups = new Groups($per_page, $filter, $orderBy, $permission);

        return $groups->paginate($this->connector);
    }

    /**
     * Fetch a single Group by id.
     *
     * @param string $id
     * @return GroupDto
     */
    public function get(string $id): GroupDto
    {
        return $this->connector
            ->send(new GroupRequest($id))
            ->dtoOrFail();
    }

    /**
     * Return the Groups matching the given ids.
     *
     * @param array $ids
     * @param int $per_page
     * @return Paginator
     */
    public function byIds(array $ids, int $per_page = 100): Paginator
    {
        return $this->groups($per_page, ['ids' => array_values($ids)]);
    }

    /**
     * Return the Groups matching a name.
     *
     * @param string $name
     * @param int $per_page
     * @return Paginator
     */
    public function named(string $name, int $per_page = 100): Paginator
    {
        return $this->groups($per_page, ['name' => $name]);
    }
}
