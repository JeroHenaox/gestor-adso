<?php

namespace App\Providers;

use App\Models\Aprendiz;
use App\Models\User;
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

        // Gate de la Semana 7: solo el administrador gestiona usuarios
        Gate::define('manage-users', function (User $user): bool {
            return $user->isAdmin();
        });
    }
}
