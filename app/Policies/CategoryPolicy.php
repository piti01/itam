<?php

namespace App\Policies;

use App\Models\Category;
use App\Models\User;

class CategoryPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Category $category): bool
    {
        // Globale Kategorien (tenant_id NULL) darf jeder angemeldete Mandant
        // sehen und nutzen; mandanteneigene nur der eigene Mandant.
        return $category->tenant_id === null
            || ($user->tenant_id !== null && $user->tenant_id === $category->tenant_id);
    }

    public function create(User $user): bool
    {
        return $user->isTenantAdmin() && $user->tenant_id !== null;
    }

    public function update(User $user, Category $category): bool
    {
        return $user->rulesTenant($category->tenant_id);
    }

    public function delete(User $user, Category $category): bool
    {
        return $user->rulesTenant($category->tenant_id);
    }
}
