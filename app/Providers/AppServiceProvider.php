<?php

namespace App\Providers;

use App\Models\StoreSetting;
use Illuminate\Support\Facades\Schema;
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
        View::composer('*', function ($view) {
            static $setting = null;
            if ($setting === null) {
                try {
                    if (Schema::hasTable('store_settings')) {
                        $setting = StoreSetting::current();
                    }
                } catch (\Throwable) {
                    $setting = null;
                }
            }
            $view->with('globalStoreSetting', $setting);
        });
    }
}
