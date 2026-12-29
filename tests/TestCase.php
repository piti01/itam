<?php

namespace Tests;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function admin(): User
    {
        return User::factory()->admin()->create();
    }

    protected function tenantAdminFor(Tenant $tenant): User
    {
        return User::factory()->create(['role' => User::ROLE_TENANT_ADMIN, 'tenant_id' => $tenant->id]);
    }

    /** Kunde, wahlweise mit Einzelrechten aus User::PERMISSIONS. */
    protected function customerFor(Tenant $tenant, string ...$permissions): User
    {
        return User::factory()->create(
            ['role' => User::ROLE_CUSTOMER, 'tenant_id' => $tenant->id] + array_fill_keys($permissions, true)
        );
    }
}
