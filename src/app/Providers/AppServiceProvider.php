<?php

namespace App\Providers;

use App\Models\Categoria;
use Illuminate\Support\ServiceProvider;
// use Illuminate\View\View;
use Illuminate\Support\Facades\View;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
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
        //Carregar SUBMENU de CATEGORIA
        View::composer('partials.site.topo', function($view){

            $categoriaMenu = Categoria::query()
            ->where('status_categoria', 'ATIVO')
            ->orderBy('nome_categoria')
            ->get();

            $view->with('categoriaMenu', $categoriaMenu);

        });

        RateLimiter::for('rec-s', fn (Request $r) => [
            Limit::perMinute(5)->by('ip:' . $r->ip()),
            Limit::perHour(5)->by(
                'email:' . Str::lower((string) $r->input('email'))
            ),
        ]);
        RateLimiter::for('rec-v', fn (Request $r) => [
            Limit::perMinute(10)->by('ip:' . $r->ip()),
            Limit::perHour(10)->by(
                'email:' . Str::lower((string) $r->input('email'))
            ),
        ]);
        RateLimiter::for('rec-r', fn (Request $r) =>
            Limit::perMinute(10)->by($r->ip()));
    }
}
