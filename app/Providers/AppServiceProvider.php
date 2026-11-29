<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Blade;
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
        Paginator::useBootstrapFive();

        // @naira($amount) prints ₦1,234,567.00 (used by the ERP views and PDFs).
        Blade::directive('naira', fn (string $expression) => "<?php echo '₦'.number_format((float) ({$expression}), 2); ?>");
    }
}
