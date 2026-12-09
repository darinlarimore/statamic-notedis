<?php

namespace Notedis\StatamicNotedis;

use Notedis\StatamicNotedis\Http\Middleware\InjectNotedisWidget;
use Notedis\StatamicNotedis\Listeners\InjectWidgetIntoResponse;
use Statamic\Events\ResponseCreated;
use Statamic\Facades\CP\Nav;
use Statamic\Facades\Permission;
use Statamic\Providers\AddonServiceProvider;
use Statamic\Statamic;

class ServiceProvider extends AddonServiceProvider
{
    protected $tags = [
        Tags\Notedis::class,
    ];

    protected $fieldtypes = [
        Fieldtypes\NotedisFieldtype::class,
    ];

    protected $routes = [
        'cp' => __DIR__.'/../routes/cp.php',
    ];

    protected $middlewareGroups = [
        'statamic.cp.authenticated' => [
            InjectNotedisWidget::class,
        ],
    ];

    protected $listen = [
        ResponseCreated::class => [
            InjectWidgetIntoResponse::class,
        ],
    ];

    protected $publishAfterInstall = true;

    public function bootAddon()
    {
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'notedis');

        $this->publishes([
            __DIR__.'/../config/notedis.php' => config_path('notedis.php'),
        ], 'notedis-config');

        // Publish the whole built widget from the daringdesigns/notedis-widget
        // package: the script, pinned-comment mode, every language, and the
        // bundled ua-parser and modern-screenshot. The widget's assetBaseUrl is
        // pointed here, so a self-hosted site loads nothing from a third-party
        // CDN.
        $this->publishes([
            \Notedis\Widget\Widget::distPath() => public_path('vendor/notedis'),
        ], 'notedis-assets');

        // The widget script is served from public/vendor/notedis, which is
        // typically gitignored, so republish it whenever Statamic installs.
        Statamic::afterInstalled(function ($command) {
            $command->call('vendor:publish', [
                '--tag' => 'notedis-assets',
                '--force' => true,
            ]);
        });

        $this->mergeConfigFrom(
            __DIR__.'/../config/notedis.php', 'notedis'
        );

        // Register CP navigation
        $this->registerCpNavigation();

        // Register permissions
        $this->registerPermissions();
    }

    protected function registerCpNavigation()
    {
        Nav::extend(function ($nav) {
            $nav->create('Notedis')
                ->section('Tools')
                ->icon('<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" /></svg>')
                ->route('notedis.settings.index')
                ->can('manage notedis');
        });
    }

    protected function registerPermissions()
    {
        // Named "manage" rather than "configure" so CP lockdown addons that
        // blanket-deny "configure *" (trendyminds/nerf, for one) don't make
        // the settings page unreachable.
        //
        // Registered through extend() rather than register(): Statamic boots
        // permissions from the CP middleware, and if that runs before this
        // addon boots, a bare register() lands after boot() has already
        // finished. The permission is then unknown to the gate, which denies
        // it to everyone -- super users included, because Gate::after only
        // grants abilities it recognises as Statamic permissions.
        Permission::extend(function ($permissions) {
            $permissions->register('manage notedis', function ($permission) {
                $permission
                    ->label('Configure Notedis')
                    ->description('Allows configuring Notedis settings');
            });
        });
    }
}
