<?php

namespace App\Support\Modules;

use Illuminate\Support\ServiceProvider;

/**
 * Basisklasse für ein Modul/Plugin.
 *
 * Ein Modul liegt unter app/Modules/<Name>/ und bringt eigene Routen,
 * Views, Controller und (optional) Migrationen mit. Es meldet seine
 * Navigationspunkte zentral an, sodass der Kern nichts über das Modul
 * wissen muss.
 */
abstract class ModuleProvider extends ServiceProvider
{
    /** Eindeutiger Modul-Schlüssel (kleingeschrieben). */
    abstract public function key(): string;

    /** Verzeichnis des Moduls. */
    abstract protected function path(): string;

    public function boot(): void
    {
        $base = rtrim($this->path(), '/');

        if (is_file($routes = $base.'/routes.php')) {
            $this->loadRoutesFrom($routes);
        }

        if (is_dir($views = $base.'/Views')) {
            $this->loadViewsFrom($views, $this->key());
        }

        if (is_dir($migrations = $base.'/Migrations')) {
            $this->loadMigrationsFrom($migrations);
        }
    }

    /**
     * Navigationsdefinition des Moduls.
     *
     * @return array{group?: string, items: array<int, array{label:string, route:string, icon?:string, can?:string, match?:string}>}
     */
    public function navigation(): array
    {
        return ['items' => []];
    }
}
