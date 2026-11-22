<?php

namespace App\Providers;

use App\Models\Aprendiz;
use App\Policies\AprendizPolicy;
use Illuminate\Support\Facades\Gate;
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
        // Registrar la Policy del modelo Aprendiz
        Gate::policy(Aprendiz::class, AprendizPolicy::class);
    }
}
