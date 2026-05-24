<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Notifications\OtpCodeNotification;
use App\Support\SystemSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;
use Laravel\Socialite\Facades\Socialite;
use App\Support\LogEditHelper; // Added for audit logging

class AuthController extends Controller
{
    public function loginForm(): View
    {
        return view('auth.login', [
            'judul' => 'Login',
            'googleReady' => $this->googleReady(),
        ]);
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'login' => ['required', 'string'],
            'password' => ['nullable', 'string'],
        ], [
            'login.required' => 'Username wajib diisi.',
        ]);

        $login = trim((string) ($credentials['login'] ?? ''));
        $password = (string) ($credentials['password'] ?? '');
        $field = 'username';
        $user = User::query()->where($field, $login)->first();

        if ($user && $user->needsOnboarding() && $password === '') {
            Auth::login($user);
            $request->session()->regenerate();

            return redirect()->route('onboarding.start');
        }

        if (! Auth::attempt([$field => $login, 'password' => $password])) {
            return back()
                ->withInput($request->only('login'))
                ->withErrors(['login' => 'Username atau password tidak cocok.']);
        }

        $request->session()->regenerate();

        if ($request->user()?->needsOnboarding()) {
            return redirect()->route('onboarding.start');
        }

        return $this->redirectAfterLogin($request);
    }

    public function requestOtpForm(): View|RedirectResponse
    {
        if (! SystemSettings::featureEnabled('otp_login_enabled')) {
            return redirect()->route('login')->withErrors(['login' => 'Login OTP sedang dinonaktifkan.']);
        }

        return view('auth.login-otp-request', [
            'judul' => 'Login OTP',
        ]);
    }

    public function kirimOtpLogin(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'login_method' => ['required', 'in:username,email'],
            'identifier' => ['required', 'string'],
        ], [
            'login_method.required' => 'Metode login OTP wajib dipilih.',
            'login_method.in' => 'Metode login OTP tidak valid.',
            'identifier.required' => 'Username atau email wajib diisi.',
        ]);

        if (! SystemSettings::featureEnabled('otp_login_enabled')) {
            return redirect()->route('login')->withErrors(['login' => 'Login OTP sedang dinonaktifkan.']);
        }

        $loginMethod = $validated['login_method'];
        $identifier = trim((string) $validated['identifier']);
        $field = $loginMethod === 'email' ? 'email' : 'username';

        $user = User::query()->where($field, $identifier)->first();

        if (! $user) {
            return back()->withInput($request->only('login_method', 'identifier'))->withErrors(['identifier' => 'Akun tidak ditemukan.']);
        }

        if (! $user->hasPermission('otp_login.use')) {
            return back()->withInput($request->only('login_method', 'identifier'))->withErrors(['identifier' => 'Role akun ini tidak diizinkan memakai login OTP.']);
        }

        if ($user->needsOnboarding()) {
            return back()->withInput($request->only('login_method', 'identifier'))->withErrors(['identifier' => 'Selesaikan aktivasi akun terlebih dahulu sebelum login OTP.']);
        }

        if (! $user->email) {
            return back()->withInput($request->only('login_method', 'identifier'))->withErrors(['identifier' => 'Email belum tersedia untuk akun ini.']);
        }

        $otp = (string) random_int(100000, 999999);
        $user->issueOtpCode($otp, now()->addMinutes(10));
        $user->notify(new OtpCodeNotification('login', $otp));

        $request->session()->put('login_otp_user_id', $user->id);

        $message = 'Kode OTP sudah dikirim ke email Anda.';

        return redirect()->route('login.otp.form')->with('success', $message);
    }

    public function formOtpLogin(Request $request): View|RedirectResponse
    {
        if (! SystemSettings::featureEnabled('otp_login_enabled')) {
            return redirect()->route('login')->withErrors(['login' => 'Login OTP sedang dinonaktifkan.']);
        }

        $userId = $request->session()->get('login_otp_user_id');
        $user = $userId ? User::find($userId) : null;

        if (! $user || ! $user->hasPermission('otp_login.use')) {
            return redirect()->route('login');
        }

        return view('auth.login-otp', [
            'judul' => 'Login OTP',
            'username' => $user->username,
            'emailMasked' => $this->maskEmail($user->email),
        ]);
    }

    public function verifikasiOtpLogin(Request $request): RedirectResponse
    {
        if (! SystemSettings::featureEnabled('otp_login_enabled')) {
            return redirect()->route('login')->withErrors(['login' => 'Login OTP sedang dinonaktifkan.']);
        }

        $validated = $request->validate([
            'otp_code' => ['required', 'digits:6'],
        ], [
            'otp_code.required' => 'Kode OTP wajib diisi.',
            'otp_code.digits' => 'Kode OTP harus 6 digit.',
        ]);

        $userId = $request->session()->get('login_otp_user_id');
        $user = $userId ? User::find($userId) : null;

        if (! $user || ! $user->hasPermission('otp_login.use')) {
            return redirect()->route('login')->withErrors(['login' => 'Sesi OTP tidak ditemukan. Silakan ulangi login OTP.']);
        }

        $otpCode = $user->activeOtpCode();

        if (! $otpCode || ! $otpCode->expired_at || now()->greaterThan($otpCode->expired_at)) {
            return back()->withErrors(['otp_code' => 'Kode OTP sudah kedaluwarsa. Silakan kirim ulang.']);
        }

        if ($validated['otp_code'] !== (string) $otpCode->code) {
            return back()->withErrors(['otp_code' => 'Kode OTP tidak cocok.']);
        }

        $user->consumeOtpCode();

        $request->session()->forget('login_otp_user_id');

        Auth::login($user, true);
        $request->session()->regenerate();

        if ($user->needsOnboarding()) {
            return redirect()->route('onboarding.start');
        }

        return $this->redirectAfterLogin($request, $user);
    }

    public function redirectGoogleLogin(): RedirectResponse
    {
        if (! $this->googleReady()) {
            return redirect()->route('login')->withErrors(['username' => 'Google login belum dikonfigurasi.']);
        }

        return Socialite::driver('google')->redirect();
    }

    public function callbackGoogleLogin(Request $request): RedirectResponse
    {
        if ($request->session()->has('google_connect_user_id')) {
            return $this->callbackGoogleConnect($request);
        }

        if (! $this->googleReady()) {
            return redirect()->route('login')->withErrors(['username' => 'Google login belum dikonfigurasi.']);
        }

        $googleUser = Socialite::driver('google')->stateless()->user();

        $user = User::query()
            ->where('google_id', $googleUser->getId())
            ->orWhere('email', $googleUser->getEmail())
            ->first();

        if (! $user) {
            return redirect()->route('login')->withErrors(['username' => 'Akun Google belum terhubung dengan akun Gudang PH.']);
        }

        if ($user->needsOnboarding()) {
            return redirect()->route('login')->withErrors(['username' => 'Selesaikan aktivasi akun terlebih dahulu.']);
        }

        $oldGoogleId = $user->google_id; // Capture old Google ID

        $user->update([
            'google_id' => $user->google_id ?: $googleUser->getId(),
            'email_verified_at' => $user->email_verified_at ?: now(),
        ]);

        if (empty($oldGoogleId) && !empty($user->google_id)) { // Only log if Google ID was actually connected
            LogEditHelper::catatPerubahan(
                [
                    'nama_tabel' => 'akun',
                    'data_id' => $user->id,
                    'nama_data' => $user->username,
                    'catatan' => 'Pengguna menghubungkan Google Sign In.',
                ],
                [
                    ['kolom' => 'Google Sign In', 'lama' => 'Tidak Terhubung', 'baru' => 'Terhubung'],
                ]
            );
        }

        Auth::login($user, true);
        $request->session()->regenerate();

        return $this->redirectAfterLogin($request, $user);
    }

    private function redirectAfterLogin(Request $request, ?User $user = null): RedirectResponse
    {
        $user ??= $request->user();
        $fallbackRoute = $user?->preferredHomeRoute() ?? 'login';
        $fallbackUrl = route($fallbackRoute);
        $intendedUrl = $request->session()->pull('url.intended');

        if (! $user || ! $intendedUrl) {
            return redirect()->to($fallbackUrl);
        }

        if (! URL::isValidUrl($intendedUrl)) {
            return redirect()->to($fallbackUrl);
        }

        $intendedPath = parse_url($intendedUrl, PHP_URL_PATH) ?: '';

        if ($intendedPath === '/dasbor' && ! $user->hasPermission('dashboard.view')) {
            return redirect()->to($fallbackUrl);
        }

        return redirect()->to($intendedUrl);
    }

    public function redirectGoogleConnect(Request $request): RedirectResponse
    {
        if (! $this->googleReady()) {
            $route = $request->session()->get('google_connect_source') === 'akun' ? 'akun.pengaturan' : 'onboarding.google';
            return redirect()->route($route)->withErrors(['google' => 'Google login tidak tersedia untuk akun ini.']);
        }

        $request->session()->put('google_connect_user_id', $request->user()->id);
        $request->session()->put('google_connect_source', $request->query('source') === 'akun' ? 'akun' : 'onboarding');

        return Socialite::driver('google')->redirect();
    }

    public function callbackGoogleConnect(Request $request): RedirectResponse
    {
        $source = $request->session()->pull('google_connect_source', 'onboarding');
        $successRoute = $source === 'akun' ? 'akun.pengaturan' : 'dasbor';
        $errorRoute = $source === 'akun' ? 'akun.pengaturan' : 'onboarding.google';

        if (! $this->googleReady()) {
            return redirect()->route($errorRoute)->withErrors(['google' => 'Google login belum dikonfigurasi.']);
        }

        $connectUserId = $request->session()->pull('google_connect_user_id');

        if (! $connectUserId) {
            return redirect()->route($errorRoute)->withErrors(['google' => 'Sesi Google login tidak ditemukan. Silakan ulangi lagi.']);
        }

        $user = User::find($connectUserId);

        if (! $user) {
            return redirect()->route($errorRoute)->withErrors(['google' => 'Akun untuk menghubungkan Google tidak ditemukan.']);
        }

        $googleUser = Socialite::driver('google')->stateless()->user();

        if (User::query()->where('google_id', $googleUser->getId())->where('id', '!=', $user->id)->exists()) {
            return redirect()->route($errorRoute)->withErrors(['google' => 'Akun Google ini sudah terhubung ke user lain.']);
        }

        $oldGoogleId = $user->google_id; // Capture old Google ID

        $user->update([
            'google_id' => $googleUser->getId(),
            'email_verified_at' => $user->email_verified_at ?: now(),
        ]);

        if (empty($oldGoogleId) && !empty($user->google_id)) { // Only log if Google ID was actually connected
            LogEditHelper::catatPerubahan(
                [
                    'nama_tabel' => 'akun',
                    'data_id' => $user->id,
                    'nama_data' => $user->username,
                    'catatan' => 'Pengguna menghubungkan Google Sign In.',
                ],
                [
                    ['kolom' => 'Google Sign In', 'lama' => 'Tidak Terhubung', 'baru' => 'Terhubung'],
                ]
            );
        }


        if ($successRoute === 'dasbor') {
            $successRoute = $user->preferredHomeRoute();
        }

        return redirect()->route($successRoute)->with('success', 'Google login berhasil dihubungkan.');
    }

    public function putuskanGoogle(Request $request): RedirectResponse
    {
        $user = $request->user();
        $oldGoogleId = $user->google_id; // Capture old Google ID

        $user->update([
            'google_id' => null,
        ]);

        if (!empty($oldGoogleId) && empty($user->google_id)) { // Only log if Google ID was actually disconnected
            LogEditHelper::catatPerubahan(
                [
                    'nama_tabel' => 'akun',
                    'data_id' => $user->id,
                    'nama_data' => $user->username,
                    'catatan' => 'Pengguna memutuskan Google Sign In.',
                ],
                [
                    ['kolom' => 'Google Sign In', 'lama' => 'Terhubung', 'baru' => 'Tidak Terhubung'],
                ]
            );
        }

        return redirect()->route('akun.pengaturan')->with('success', 'Google Sign In berhasil diputuskan.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function maskEmail(?string $email): string
    {
        if (! $email || ! str_contains($email, '@')) {
            return '-';
        }

        [$local, $domain] = explode('@', $email, 2);
        $length = mb_strlen($local);

        if ($length <= 2) {
            $maskedLocal = $local . str_repeat('*', 2);
        } else {
            $maskedLocal = mb_substr($local, 0, 2) . str_repeat('*', max($length - 2, 2));
        }

        return $maskedLocal . '@' . $domain;
    }

    private function googleReady(): bool
    {
        return SystemSettings::featureEnabled('google_login_enabled')
            && filled(config('services.google.client_id'))
            && filled(config('services.google.client_secret'))
            && filled(config('services.google.redirect'));
    }
}
