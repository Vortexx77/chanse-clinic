<?php

namespace App\Providers;

use App\Models\Department;
use App\Models\VisitRequest;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Model::shouldBeStrict(! $this->app->isProduction());
        URL::forceHttps($this->app->isProduction());
        Password::defaults(fn () => Password::min(12));

        View::composer('components.layout', fn ($view) => $view->with('footerServices', once(fn () => Department::published()->limit(5)->get())));
        View::composer('components.admin.layout', fn ($view) => $view->with('waitingCount', VisitRequest::waiting()->count()));
    }
}
