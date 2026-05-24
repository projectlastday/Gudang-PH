<?php

namespace App\Providers;

use App\Support\SystemSettings;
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
        View::composer('*', function ($view) {
            $logoPath = SystemSettings::logoPath();

            $view->with('websiteLogoPath', $logoPath);
            $view->with('websiteLogoUrl', asset($logoPath));
            $view->with('systemName', SystemSettings::systemName());
            $view->with('schoolName', SystemSettings::schoolName());
            $view->with('aiChatEnabled', SystemSettings::featureEnabled('ai_chat_enabled'));
            $view->with('googleLoginEnabled', SystemSettings::featureEnabled('google_login_enabled'));
            $view->with('otpLoginEnabled', SystemSettings::featureEnabled('otp_login_enabled'));
        });
    }
}
