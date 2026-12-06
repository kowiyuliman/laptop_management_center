<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(\App\Integrations\MeshCentral\MeshCentralClientInterface::class, function () {
            $driver = config('meshcentral.driver', 'mock');
            if ($driver === 'meshctrl') {
                return new \App\Integrations\MeshCentral\MeshCtrlAdapter(
                    url: config('meshcentral.url'),
                    user: config('meshcentral.user'),
                    password: config('meshcentral.password'),
                    meshCtrlPath: config('meshcentral.meshctrl_path', 'meshctrl'),
                    ignoreTls: config('meshcentral.ignore_tls', true),
                    timeout: config('meshcentral.timeout', 60),
                    fallbackUrl: config('meshcentral.fallback_url')
                );
            }

            return new \App\Integrations\MeshCentral\MockMeshClient();
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
