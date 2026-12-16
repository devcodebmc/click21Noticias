<?php

namespace App\Providers;

use App\Models\Category;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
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
        Gate::define('manage-editorial', fn (User $user): bool => $user->hasAnyRole(['admin', 'editor']));
        Gate::define('manage-users', fn (User $user): bool => $user->hasRole('admin'));

        View::composer('news.layout', function ($view): void {
            $categories = Category::where('is_active', true)->orderBy('name')->get();
            $socials = collect(config('socials', []))
                ->filter(fn ($url) => is_string($url)
                    && filter_var($url, FILTER_VALIDATE_URL)
                    && in_array(parse_url($url, PHP_URL_SCHEME), ['http', 'https'], true));

            $view
                ->with('socials', $socials)
                ->with('categories', $categories);
        });
    }
}
