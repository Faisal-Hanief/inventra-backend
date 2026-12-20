<?php

namespace App\Providers;

use App\Services\Notifikasi;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Lonceng notifikasi di header web (hanya untuk halaman yang memakai layout utama).
        View::composer('components.layouts.app', function ($view) {
            $view->with('notifikasi', auth()->check() ? Notifikasi::daftar() : []);
        });
    }
}
