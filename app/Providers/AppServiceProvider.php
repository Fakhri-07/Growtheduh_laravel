<?php

namespace App\Providers;

use App\Http\Responses\FilamentLogoutResponse;
use App\Models\SiteSetting;
use App\Services\Payments\PaymentGateway;
use App\Services\Payments\SimulatedPaymentGateway;
use Filament\Auth\Http\Responses\Contracts\LogoutResponse;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Signing out of the admin panel returns to the unified /login.
        $this->app->bind(LogoutResponse::class, FilamentLogoutResponse::class);

        // DEVELOPMENT: payments are simulated. Bind a real gateway here in a future phase.
        $this->app->bind(PaymentGateway::class, SimulatedPaymentGateway::class);
    }

    public function boot(): void
    {
        // Brand, contact and page settings are available in every public view.
        View::composer(['layouts.*', 'pages.*', 'components.*', 'errors.*', 'auth.*', 'dashboard.*'], function ($view) {
            $view->with('settings', SiteSetting::current());
        });

        // Password-reset email in Indonesian.
        ResetPassword::toMailUsing(function (object $notifiable, string $token) {
            $url = route('password.reset', ['token' => $token, 'email' => $notifiable->getEmailForPasswordReset()]);
            $minutes = config('auth.passwords.'.config('auth.defaults.passwords').'.expire');

            return (new MailMessage)
                ->subject('Atur ulang kata sandi akun GROWTHEDUH')
                ->greeting('Halo '.$notifiable->name.',')
                ->line('Kami menerima permintaan untuk mengatur ulang kata sandi akun GROWTHEDUH Anda.')
                ->action('Atur ulang kata sandi', $url)
                ->line("Tautan ini berlaku selama {$minutes} menit.")
                ->line('Jika Anda tidak meminta pengaturan ulang kata sandi, abaikan email ini. Kata sandi Anda tidak akan berubah.')
                ->salutation('Salam hangat, Tim GROWTHEDUH');
        });
    }
}
