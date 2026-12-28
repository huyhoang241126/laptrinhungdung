<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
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
        // Giao diện dùng Bootstrap 5, nên phân trang cũng phải dùng Bootstrap 5
        // (mặc định Laravel dùng Tailwind -> icon mũi tên SVG bị phóng to khổng lồ).
        Paginator::useBootstrapFive();
    }
}
