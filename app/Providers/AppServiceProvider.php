<?php

namespace App\Providers;

use App\Models\BlogComment;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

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
        // Laravel's own pagination links, with Bootstrap 5 markup.
        Paginator::useBootstrapFive();

        // Numbers shown next to admin menu items ('count' in config/site.php): comments waiting for review
        // on articles that are on the site. A view composer, so no view has to query the database itself.
        View::composer('components.admin.sidebar', function ($view) {
            $view->with('counts', [
                'pending_comments' => BlogComment::pending()->whereHas('blog')->count(),
            ]);
        });

        // Signing in proves who someone is; this rule decides who may manage content.
        Gate::define('manage-content', fn (User $user) => $user->is_admin === true);

        // Two limits on sign-in attempts: 5 per minute for one email from one address
        // (guessing one password), and 20 per minute from one address (trying many emails).
        RateLimiter::for('login', function (Request $request) {
            $email = $request->input('email');
            $email = is_string($email) ? Str::lower(trim($email)) : '';

            return [
                Limit::perMinute(5)->by('email:'.$email.'|'.$request->ip()),
                Limit::perMinute(20)->by('ip:'.$request->ip()),
            ];
        });

        // The public comment form: 3 per minute and 20 per day from one address. The address is
        // only kept in the cache for the limiter; comments store just the name and the text.
        RateLimiter::for('comments', function (Request $request) {
            return [
                Limit::perMinute(3)->by('minute:'.$request->ip()),
                Limit::perDay(20)->by('day:'.$request->ip()),
            ];
        });
    }
}
