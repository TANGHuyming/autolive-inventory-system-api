<?php

namespace App\Services;

use App\Models\Role;
use Illuminate\Database\Eloquent\Collection;

class RoleService
{
    public function list(?string $name = null): Collection
    {
        return Role::query()
            ->with(['employees'])
            ->when($name, function ($q) use ($name) {
                return $q->where('name', 'ILIKE', "%{$name}%");
            })
            ->get();
    }

    public function create(array $data): Role
    {
        return Role::create($data);
    }

    public function update(Role $role, array $data): void
    {
        $role->update($data);
    }

    public function delete(Role $role): void
    {
        $role->delete();
    }
}
