<?php

namespace App\Modules\VirtualAssets;

use App\Support\Modules\ModuleProvider;

/**
 * Modul: Virtuelle Assets (Software, Cloud, sonstige) samt Vorlagen und der
 * Verknüpfung zu Hardware-Geräten. Eigenständig neben dem Assets-Modul – der
 * Kern weiß nichts davon, außer dass es in config/assetmanagement.php gelistet
 * ist.
 */
class VirtualAssetsServiceProvider extends ModuleProvider
{
    public function key(): string
    {
        return 'virtual';
    }

    protected function path(): string
    {
        return __DIR__;
    }

    public function navigation(): array
    {
        return [
            'group' => __('nav.group_software'),
            'order' => 20,
            'items' => [
                [
                    'label' => __('nav.virtual_assets'),
                    'route' => 'virtual-assets.index',
                    'match' => 'virtual-assets.*',
                ],
            ],
        ];
    }
}
