<?php

namespace App\Providers;

use App\Models\Astrologer;
use App\Models\Consultation;
use App\Models\Transaction;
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
        View::composer('layouts.admin', function ($view) {
            $notifications = collect();

            $unverifiedAstrologers = Astrologer::where('is_verified', false)->count();
            if ($unverifiedAstrologers > 0) {
                $notifications->push([
                    'icon'  => 'bi-person-vcard text-warning',
                    'title' => "{$unverifiedAstrologers} Astrologer(s) Awaiting ID Scan",
                    'sub'   => 'Waiting for astrologer self-verification via ID card',
                    'time'  => 'Self-service',
                    'url'   => route('admin.astrologers.index', ['verified' => 0]),
                ]);
            }

            $recentConsultations = Consultation::with(['user:id,name', 'astrologer:id,name'])
                ->latest()
                ->take(3)
                ->get();

            foreach ($recentConsultations as $consultation) {
                $userName = $consultation->user?->name ?? 'Customer';
                $astroName = $consultation->astrologer?->name ?? 'Astrologer';
                $notifications->push([
                    'icon'  => 'bi-chat-dots-fill text-primary',
                    'title' => "Consultation #{$consultation->id} ({$consultation->status})",
                    'sub'   => "{$userName} with {$astroName}",
                    'time'  => $consultation->created_at?->diffForHumans() ?? 'Recently',
                    'url'   => route('admin.consultations.show', $consultation),
                ]);
            }

            $recentRecharges = Transaction::with('user:id,name')
                ->where('type', 'credit')
                ->latest()
                ->take(2)
                ->get();

            foreach ($recentRecharges as $txn) {
                $userName = $txn->user?->name ?? 'Customer';
                $notifications->push([
                    'icon'  => 'bi-wallet2 text-success',
                    'title' => 'Wallet +₹' . number_format((float) $txn->amount, 0),
                    'sub'   => "{$userName} • {$txn->reference_id}",
                    'time'  => $txn->created_at?->diffForHumans() ?? 'Recently',
                    'url'   => route('admin.wallet.index'),
                ]);
            }

            $view->with('adminNotifications', $notifications);
        });
    }
}
