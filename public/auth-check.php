<?php

declare(strict_types=1);

use App\Support\SystemSettings;
use Illuminate\Contracts\Console\Kernel;

require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

header('Content-Type: text/html; charset=utf-8');

function yn(bool $v): string { return $v ? '✅' : '❌'; }
function h(string $v): string { return htmlspecialchars($v, ENT_QUOTES, 'UTF-8'); }
function row(string $k, string $v, bool $ok = true): void {
    echo '<tr><td style="padding:8px;border:1px solid #334155">'.h($k).'</td><td style="padding:8px;border:1px solid #334155">'.yn($ok).'</td><td style="padding:8px;border:1px solid #334155">'.h($v).'</td></tr>';
}

$dbOk = false;
$dbMsg = '-';
try {
    \DB::connection()->getPdo();
    $dbOk = true;
    $dbMsg = 'DB connected';
} catch (Throwable $e) {
    $dbMsg = $e->getMessage();
}

$mailHost = (string) config('mail.mailers.smtp.host');
$mailPort = (int) config('mail.mailers.smtp.port');
$mailUser = (string) config('mail.mailers.smtp.username');
$mailPass = (string) config('mail.mailers.smtp.password');

$smtpSocketOk = false;
$smtpSocketMsg = 'Skipped';
if ($mailHost !== '' && $mailPort > 0) {
    $errno = 0; $errstr = '';
    $fp = @fsockopen($mailHost, $mailPort, $errno, $errstr, 5.0);
    if ($fp) {
        $smtpSocketOk = true;
        $smtpSocketMsg = 'Socket connect OK';
        fclose($fp);
    } else {
        $smtpSocketMsg = "Socket failed: {$errno} {$errstr}";
    }
}

$googleClientId = (string) config('services.google.client_id');
$googleSecret = (string) config('services.google.client_secret');
$googleRedirect = (string) config('services.google.redirect');

$otpEnabled = (bool) SystemSettings::featureEnabled('otp_login_enabled');
$googleEnabled = (bool) SystemSettings::featureEnabled('google_login_enabled');

?><!doctype html>
<html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Auth Check</title></head>
<body style="font-family:Arial;background:#0f172a;color:#e2e8f0;padding:24px">
<h2>Auth/Onboarding Check</h2>
<table style="width:100%;border-collapse:collapse;background:#111827">
<?php row('APP_ENV', (string) config('app.env'), config('app.env') === 'production'); ?>
<?php row('APP_URL', (string) config('app.url'), (string) config('app.url') !== 'http://localhost'); ?>
<?php row('DB', $dbMsg, $dbOk); ?>
<?php row('OTP Feature', $otpEnabled ? 'Enabled' : 'Disabled', $otpEnabled); ?>
<?php row('Google Feature', $googleEnabled ? 'Enabled' : 'Disabled', $googleEnabled); ?>
<?php row('SMTP Host', $mailHost !== '' ? $mailHost : 'Missing', $mailHost !== ''); ?>
<?php row('SMTP Port', $mailPort > 0 ? (string)$mailPort : 'Missing', $mailPort > 0); ?>
<?php row('SMTP Username', $mailUser !== '' ? 'Configured' : 'Missing', $mailUser !== ''); ?>
<?php row('SMTP Password', $mailPass !== '' ? 'Configured' : 'Missing', $mailPass !== ''); ?>
<?php row('SMTP Socket', $smtpSocketMsg, $smtpSocketOk); ?>
<?php row('Google Client ID', $googleClientId !== '' ? 'Configured' : 'Missing', $googleClientId !== ''); ?>
<?php row('Google Secret', $googleSecret !== '' ? 'Configured' : 'Missing', $googleSecret !== ''); ?>
<?php row('Google Redirect', $googleRedirect !== '' ? $googleRedirect : 'Missing', $googleRedirect !== ''); ?>
</table>
<p style="margin-top:16px;color:#94a3b8">If onboarding 500 happens during OTP send, usually SMTP config/auth is invalid.</p>
</body></html>
