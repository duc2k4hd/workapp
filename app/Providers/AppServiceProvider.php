<?php

declare(strict_types=1);

namespace App\Providers;

use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Schema;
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
        Schema::defaultStringLength(191);

        $locale = (string) config('workapp.locale', 'vi');
        App::setLocale($locale);
        Carbon::setLocale($locale);
        CarbonImmutable::setLocale($locale);
        Date::use(CarbonImmutable::class);

        View::composer('layouts.app', function (\Illuminate\View\View $view): void {
            $user = Auth::user();
            if ($user === null) {
                $view->with('shellProjects', collect())
                    ->with('unreadNotificationCount', 0)
                    ->with('activeTimeEntry', null);

                return;
            }

            $view->with(
                'shellProjects',
                $user->projects()->orderBy('sort_order')->orderBy('name')->limit(30)->get(['id', 'name', 'color'])
            )->with(
                'unreadNotificationCount',
                $user->unreadNotifications()->count()
            )->with(
                'activeTimeEntry',
                $user->timeEntries()->whereNull('ended_at')->with('task:id,title')->latest('id')->first()
            );
        });
    }
}
