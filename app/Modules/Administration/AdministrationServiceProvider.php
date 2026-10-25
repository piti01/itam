<?php

namespace App\Modules\Administration;

use App\Support\Modules\ModuleProvider;

class AdministrationServiceProvider extends ModuleProvider
{
    public function key(): string
    {
        return 'admin';
    }

    protected function path(): string
    {
        return __DIR__;
    }

    public function navigation(): array
    {
        return [
            'group' => __('nav.group_administration'),
            'order' => 90,
            'items' => [
                [
                    'label' => __('nav.tenants'),
                    'route' => 'tenants.index',
                    'match' => 'tenants.*',
                    'can' => 'admin',
                ],
                [
                    'label' => __('nav.users'),
                    'route' => 'users.index',
                    'match' => 'users.*',
                    'can' => 'admin',
                ],
                [
                    'label' => __('nav.legal_pages'),
                    'route' => 'legal.index',
                    'match' => 'legal.*',
                    'can' => 'admin',
                ],
                [
                    'label' => __('nav.system_status'),
                    'route' => 'system.status',
                    'match' => 'system.*',
                    'can' => 'admin',
                ],
            ],
        ];
    }
}
