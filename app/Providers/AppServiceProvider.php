<?php
namespace App\Providers;

use App\Models\Product;
use App\Services\Cart;
use App\Support\Money;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\{Blade, View};
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}
    public function boot(): void
    {
        Blade::directive('money',fn ($expression)=>'<?php echo e(\App\Support\Money::format('.$expression.')); ?>');
        Paginator::defaultView('partials.pagination');
        View::composer(['layouts.shop','catalog','admin.product'],function ($view) {
            $view->with('categories',Product::where('active',true)->distinct()->orderBy('category')->pluck('category'));
            $view->with('cartCount',app(Cart::class)->count());
        });
    }
}
