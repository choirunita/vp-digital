<?php

namespace App\Providers;

use Illuminate\Support\Facades\DB;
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
        View::composer('layouts.app', function ($view): void {
            $pendingVendorCount = 0;
            $pendingPcsAccountCount = 0;
            $pendingApprovalCount = 0;
            if (auth()->check() && auth()->user()->role === 'checker') {
                $pendingVendorCount = DB::table('vendors')->where('status', 'PENDING')->count()
                    + DB::table('vendor_changes')->where('status', 'PENDING')->count();
                $pendingPcsAccountCount = DB::table('pcs_accounts')->where('status', 'PENDING')->count()
                    + DB::table('pcs_account_changes')->where('status', 'PENDING')->count();
                $pendingApprovalCount = DB::table('vp')->where('status', 'DIAJUKAN')->count();
            } elseif (auth()->check() && auth()->user()->role === 'approver1') {
                $pendingApprovalCount = DB::table('vp')->where('status', 'DIPERIKSA')->count();
            } elseif (auth()->check() && auth()->user()->role === 'approver2') {
                $pendingApprovalCount = DB::table('vp')->whereIn('status', ['DISETUJUI', 'DICETAK'])->count();
            }
            $view->with(compact('pendingVendorCount', 'pendingPcsAccountCount', 'pendingApprovalCount'));
        });
    }
}
