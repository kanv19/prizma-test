<?php

namespace App\Providers;

use Illuminate\Foundation\Events\DiagnosingHealth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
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
     *
     * Health check /up проверяет не только загрузку Laravel, но и MySQL: подключение и наличие
     * схемы (таблица orders). Исключение превращает ответ в 500 / {"status":"down"},
     * текст ошибки попадает только в лог.
     */
    public function boot(): void
    {
        Event::listen(DiagnosingHealth::class, function (): void {
            DB::table('orders')->limit(1)->exists();
        });
    }
}
