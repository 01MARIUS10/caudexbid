<?php

namespace App\Providers;

use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

/**
 * Enregistre :
 * - les vues de chaque écran : les fichiers .blade.php rangés à côté du controller et de routes.php
 *   (tout dossier de app/Http/Site et app/Http/Backoffice qui en contient, quelle que soit la profondeur).
 *   Namespace = nom du dossier de l'écran (sans « _ », en kebab-case), préfixé par l'espace :
 *     Http/Site/Product                          => product::show
 *     Http/Backoffice/Admin/LotAndPlant/Product  => admin-product::show
 *     Http/Backoffice/Admin/SessionReport        => admin-session-report::index
 *     Http/Backoffice/Premium/{...}              => premium-…::
 *   Le préfixe évite qu'un écran du site et un écran du back office de même nom partagent un namespace ;
 *   un composant propre à l'écran est un .blade.php du même dossier (Dashboard/stat.blade.php => <x-admin-dashboard::stat />) ;
 * - les middlewares (app/Http/Middleware/*.php) qui déclarent une constante ALIAS
 *   (ex. Http/Middleware/EnsureGrade => « grade »).
 *
 * Les routes sont regroupées par point d'entrée (app/Http/Api/route.php, app/Http/Backoffice/route.php, app/Http/Site/route.php),
 * appelés par routes/api.php et routes/web.php.
 */
class ModuleServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Un dossier de vues par écran : namespace = préfixe de l'espace + nom du dossier de l'écran.
        $areas = [
            'Http/Site' => '',
            'Http/Backoffice/Admin' => 'admin-',
            'Http/Backoffice/Premium' => 'premium-',
        ];

        $registered = [];
        foreach ($areas as $area => $prefix) {
            foreach ($this->viewDirectories(app_path($area)) as $dir) {
                $namespace = $prefix.Str::kebab(ltrim(basename($dir), '_'));
                // Deux écrans avec le même namespace : l'un masquerait les vues de l'autre (ex. « show »).
                if (isset($registered[$namespace])) {
                    throw new \LogicException("Namespace de vues « {$namespace} » en double : {$registered[$namespace]} et {$dir}.");
                }
                $registered[$namespace] = $dir;
                $this->loadViewsFrom($dir, $namespace);
                // Composants propres à l'écran : x.blade.php du même dossier => <x-{namespace}::x />.
                Blade::anonymousComponentPath($dir, $namespace);
            }
        }

        $this->registerMiddlewareAliases($this->app->make(Router::class));
    }

    private function registerMiddlewareAliases(Router $router): void
    {
        $files = array_merge(
            glob(app_path('Http/Middleware/*.php')) ?: [],
        );

        foreach ($files as $file) {
            $class = 'App\\'.str_replace(['/', '.php'], ['\\', ''], substr($file, strlen(app_path()) + 1));
            if (class_exists($class) && defined("{$class}::ALIAS")) {
                $router->aliasMiddleware($class::ALIAS, $class);
            }
        }
    }

    /** @return list<string> dossiers d'écran sous $root (contenant au moins un .blade.php), à toute profondeur */
    private function viewDirectories(string $root): array
    {
        if (! is_dir($root)) {
            return [];
        }

        $dirs = [];
        $items = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::SELF_FIRST,
        );
        foreach ($items as $item) {
            if ($item->isDir() && glob($item->getPathname().'/*.blade.php')) {
                $dirs[] = $item->getPathname();
            }
        }
        sort($dirs);

        return $dirs;
    }
}
