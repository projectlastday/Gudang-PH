<?php

namespace App\Http\Controllers;

use App\Notifications\OtpCodeNotification;
use App\Support\SystemSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OnboardingController extends Controller
{
    public function start(Request $request): View|RedirectResponse
    {
        if (! $request->user()->needsOnboarding()) {
            return redirect()->route('dasbor');
        }

        return view('auth.onboarding', [
            'judul' => 'Aktivasi Akun',
            'user' => $request->user(),
        ]);
    }

    public function kirimOtp(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (! $user->needsOnboarding()) {
            return redirect()->route('dasbor');
        }

        $validated = $request->validate([
            'email' => [
                'required',
                'string',
                'email',
                'max:100',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'password' => ['required', 'string', 'min:8', 'max:72', 'confirmed'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah digunakan.',
            'password.required' => 'Password baru wajib diisi.',
            'password.confirmed' => 'Konfirmasi password tidak sama.',
        ]);

        $otp = (string) random_int(100000, 999999);
        $email = strtolower(trim($validated['email']));

        $user->update([
            'email' => $email,
        ]);

        $user->issueOtpCode($otp, now()->addMinutes(10));
        $request->session()->put('onboarding_password_hash', Hash::make($validated['password']));
        $user->notify(new OtpCodeNotification('onboarding', $otp));

        $message = 'Kode OTP sudah dikirim ke email Anda.';

        return redirect()->route('onboarding.verify')->with('success', $message);
    }

    public function verifyForm(Request $request): View|RedirectResponse
    {
        if (! $request->user()->needsOnboarding()) {
            return redirect()->route('dasbor');
        }

        if (! $request->user()->email) {
            return redirect()->route('onboarding.start');
        }

        return view('auth.onboarding-otp', [
            'judul' => 'Verifikasi OTP',
        ]);
    }

    public function verify(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'otp_code' => ['required', 'digits:6'],
        ], [
            'otp_code.required' => 'Kode OTP wajib diisi.',
            'otp_code.digits' => 'Kode OTP harus 6 digit.',
        ]);

        $otpCode = $user->activeOtpCode();

        if (! $otpCode || ! $otpCode->expired_at || now()->greaterThan($otpCode->expired_at)) {
            return back()->withErrors(['otp_code' => 'Kode OTP sudah kedaluwarsa. Silakan kirim ulang.']);
        }

        if ($validated['otp_code'] !== (string) $otpCode->code) {
            return back()->withErrors(['otp_code' => 'Kode OTP tidak cocok.']);
        }

        $passwordHash = $request->session()->pull('onboarding_password_hash');

        if (! $passwordHash) {
            return redirect()->route('onboarding.start')->withErrors(['email' => 'Sesi aktivasi habis. Silakan isi ulang email dan password baru.']);
        }

        $user->update([
            'email_verified_at' => now(),
            'password' => $passwordHash,
        ]);

        $user->consumeOtpCode();

        return redirect()->route('onboarding.google')->with('success', 'Email dan password berhasil diperbarui. Anda bisa hubungkan Google atau lewati.');
    }

    public function resendOtp(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (! $user->needsOnboarding() || ! $user->email) {
            return redirect()->route('onboarding.start');
        }

        $otp = (string) random_int(100000, 999999);
        $user->issueOtpCode($otp, now()->addMinutes(10));
        $user->notify(new OtpCodeNotification('onboarding', $otp));

        $message = 'Kode OTP baru sudah dikirim ke email Anda.';

        return back()->with('success', $message);
    }

    public function google(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if ($user->needsOnboarding()) {
            return redirect()->route('onboarding.start');
        }

        if (filled($user->google_id)) {
            return redirect()->route($user->preferredHomeRoute());
        }

        return view('auth.onboarding-google', [
            'judul' => 'Hubungkan Google',
            'googleReady' => SystemSettings::featureEnabled('google_login_enabled')
                && filled(config('services.google.client_id'))
                && filled(config('services.google.client_secret'))
                && filled(config('services.google.redirect')),
        ]);
    }

    public function skipGoogle(Request $request): RedirectResponse
    {
        return redirect()->route($request->user()->preferredHomeRoute());
    }
}
