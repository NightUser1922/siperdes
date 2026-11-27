<?php

namespace App\Providers;

use App\Models\PermohonanSurat;
use App\Models\Notifikasi;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;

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
        View::composer('layouts.app', function ($view) {
            try {
                $view->with('jumlahPermohonanWargaMenunggu', PermohonanSurat::where('status', 'Menunggu')->count());
                $view->with('jumlahNotifikasiBelumDibaca', auth()->check()
                    ? Notifikasi::where('id_user', auth()->id())->whereNull('dibaca_pada')->count()
                    : 0);
            } catch (\Throwable) {
                $view->with('jumlahPermohonanWargaMenunggu', 0);
                $view->with('jumlahNotifikasiBelumDibaca', 0);
            }
        });
    }
}
