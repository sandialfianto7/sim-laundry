<?php

namespace App\Providers;

use App\Models\Keluhan;
use App\Models\Pembayaran;
use App\Models\TransaksiLaundry;
use App\Policies\KeluhanPolicy;
use App\Policies\PembayaranPolicy;
use App\Policies\TransaksiPolicy;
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
        // Pastikan environment produksi tidak pernah membocorkan stack trace
        // atau variabel lingkungan lewat halaman error.
        if ($this->app->isProduction()) {
            config(['app.debug' => false]);
        }

        Gate::policy(TransaksiLaundry::class, TransaksiPolicy::class);
        Gate::policy(Pembayaran::class, PembayaranPolicy::class);
        Gate::policy(Keluhan::class, KeluhanPolicy::class);
    }
}
