<?php

namespace App\Providers;

use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        if ($this->app->environment('production')) {
        URL::forceScheme('https');
    }
        // Pastikan masa berlaku OTP bertipe angka (beberapa driver PDO mengembalikan string)
        \Seshac\Otp\Models\Otp::retrieved(function ($otp) {
            $otp->setRawAttributes(array_merge($otp->getAttributes(), ['validity' => (int) $otp->validity]), true);
        });

        // Lencana di navbar: notifikasi belum dibaca & isi keranjang
        View::composer('layouts.navbar', function ($view) {
            $u = auth()->user();
            $view->with([
                'notifBaru' => $u ? DB::table('notifications')->where('user_id', $u->user_id)->where('is_dibaca', 0)->count() : 0,
                'jumlahKeranjang' => $u && $u->isUser()
                    ? DB::table('cart_items as ci')->join('carts as c', 'c.cart_id', '=', 'ci.cart_id')->where('c.user_id', $u->user_id)->count()
                    : 0,
            ]);
        });
    }
}
