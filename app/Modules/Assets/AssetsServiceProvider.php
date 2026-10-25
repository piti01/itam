<?php

namespace App\Modules\Assets;

use App\Support\Modules\ModuleProvider;

class AssetsServiceProvider extends ModuleProvider
{
    public function key(): string
    {
        return 'assets';
    }

    protected function path(): string
    {
        return __DIR__;
    }

    public function navigation(): array
    {
        return [
            // Gruppe „Hardware" – die Geräte selbst und ihr direktes Umfeld.
            [
                'group' => __('nav.group_hardware'),
                'order' => 10,
                'items' => [
                    [
                        'label' => __('nav.devices'),
                        'route' => 'assets.index',
                        'match' => 'assets.*',
                    ],
                    [
                        'label' => __('nav.support_overview'),
                        'route' => 'support.index',
                        'match' => 'support.index',
                    ],
                    [
                        'label' => __('nav.labels'),
                        'route' => 'labels.index',
                        'match' => 'labels.*',
                        'gate' => 'print-labels',
                    ],
                ],
            ],
            // Gruppe „Verwaltung" – geteilte Stammdaten (Hardware + virtuell).
            [
                'group' => __('nav.group_administration'),
                'order' => 90,
                'items' => [
                    [
                        'label' => __('nav.templates'),
                        'route' => 'templates.index',
                        'match' => 'templates.*',
                        'gate' => 'manage-master-data',
                    ],
                    [
                        'label' => __('nav.categories'),
                        'route' => 'categories.index',
                        'match' => 'categories.*',
                        'gate' => 'manage-master-data',
                    ],
                    [
                        'label' => __('nav.locations'),
                        'route' => 'locations.index',
                        'match' => 'locations.*',
                        'gate' => 'manage-master-data',
                    ],
                    [
                        'label' => __('nav.warranty_types'),
                        'route' => 'warranty-types.index',
                        'match' => 'warranty-types.*',
                        'gate' => 'manage-master-data',
                    ],
                ],
            ],
        ];
    }
}
