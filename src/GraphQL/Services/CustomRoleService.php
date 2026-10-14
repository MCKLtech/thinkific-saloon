<?php

namespace WooNinja\ThinkificSaloon\GraphQL\Services;

use Saloon\PaginationPlugin\Paginator;
use WooNinja\ThinkificSaloon\GraphQL\DataTransferObjects\CustomRoles\CustomRole;
use WooNinja\ThinkificSaloon\GraphQL\Requests\CustomRoles\CustomRole as CustomRoleRequest;
use WooNinja\ThinkificSaloon\GraphQL\Requests\CustomRoles\CustomRoles;
use WooNinja\ThinkificSaloon\GraphQL\Requests\CustomRoles\CustomRoleUsers;

class CustomRoleService extends Resource
{
    /**
     * Return the Site CustomRoles.
     *
     * @param int $per_page
     * @return Paginator
     */
    public function roles(int $per_page = 50): Paginator
    {
        return (new CustomRoles($per_page))
            ->paginate($this->connector);
    }

    /**
     * Fetch a single CustomRole by id.
     *
     * @param string $id
     * @return CustomRole|null
     */
    public function role(string $id): ?CustomRole
    {
        return $this->connector
            ->send(new CustomRoleRequest($id))
            ->dto();
    }

    /**
     * Return the Users assigned to a CustomRole.
     *
     * @param string $custom_role_id
     * @param int $per_page
     * @return Paginator
     */
    public function users(string $custom_role_id, int $per_page = 50): Paginator
    {
        return (new CustomRoleUsers($custom_role_id, $per_page))
            ->paginate($this->connector);
    }
}
