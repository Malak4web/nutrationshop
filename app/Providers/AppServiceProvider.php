<?php

namespace App\Providers;

use App\Models\StoreSetting;
use App\Support\StoreBootstrapData;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        View::composer('app', function ($view): void {
            $path = trim(request()->path(), '/');
            $isAdmin = str_starts_with($path, 'admin');

            $bootstrapPayload = null;
            if (! $isAdmin) {
                try {
                    $bootstrapPayload = StoreBootstrapData::payload();
                } catch (\Throwable) {
                    $bootstrapPayload = null;
                }
            }

            $settings = StoreSetting::allResolved();

            $view->with([
                'bootstrapPayload' => $bootstrapPayload,
                'isHomeRoute' => $path === '' || $path === 'ar',
                'ga4Id' => trim((string) ($settings['ga4_measurement_id'] ?? '')),
                'gtmId' => trim((string) ($settings['gtm_container_id'] ?? '')),
            ]);
        });
    }
}
