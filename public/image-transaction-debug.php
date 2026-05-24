<?php
// Temporary diagnostic for Barang Masuk transaction images. DELETE after testing.
error_reporting(E_ALL);
ini_set('display_errors', '1');

$candidates = [__DIR__, dirname(__DIR__)];
$base = null;
foreach ($candidates as $candidate) {
    if (is_file($candidate . '/vendor/autoload.php') && is_file($candidate . '/bootstrap/app.php')) {
        $base = $candidate;
        break;
    }
}
if (! $base) {
    http_response_code(500);
    echo 'Laravel base not found. Put this file either in Laravel root or public folder.';
    exit;
}
require $base . '/vendor/autoload.php';
$app = require $base . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;

$id = (int)($_GET['id'] ?? 0);
$doFix = isset($_GET['fix']) && $_GET['fix'] === '1';
$doClearMissing = isset($_GET['clear_missing']) && $_GET['clear_missing'] === '1';
if ($id <= 0) { $id = (int) DB::table('barang_masuk')->latest('id')->value('id'); }

$row = DB::table('barang_masuk')->where('id', $id)->first();
function h($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function decode_paths($value) {
    if (is_array($value)) return $value;
    if (!$value) return [];
    $decoded = json_decode($value, true);
    return is_array($decoded) ? $decoded : [$value];
}
function detect_ext_from_mime($mime) {
    return match ($mime) {
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
        default => null,
    };
}
$messages = [];
if (!$row) {
    http_response_code(404);
    echo 'barang_masuk not found';
    exit;
}

$paths = decode_paths($row->gambar_paths ?? null);
$updatedPaths = $paths;

if ($doClearMissing) {
    $kept = [];
    foreach ($paths as $rel) {
        $rel = ltrim((string)$rel, '/');
        if (is_file(public_path($rel))) {
            $kept[] = $rel;
        } else {
            $messages[] = "Removed missing DB image path: {$rel}";
        }
    }
    DB::table('barang_masuk')->where('id', $id)->update([
        'gambar_paths' => json_encode(array_values($kept), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
        'updated_at' => now(),
    ]);
    $paths = $kept;
    $messages[] = 'Database gambar_paths cleaned from missing files.';
}

if ($doFix) {
    foreach ($paths as $i => $rel) {
        $rel = ltrim((string)$rel, '/');
        $file = public_path($rel);
        if (!is_file($file)) continue;
        $mime = function_exists('mime_content_type') ? @mime_content_type($file) : null;
        $wanted = detect_ext_from_mime($mime);
        if (!$wanted) continue;
        $current = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        $same = ($wanted === 'jpg' && in_array($current, ['jpg','jpeg'], true)) || $wanted === $current;
        if ($same) continue;

        $newRel = preg_replace('/\.[^.\/]+$/', '.' . $wanted, $rel);
        if ($newRel === $rel) $newRel = $rel . '.' . $wanted;
        $newFile = public_path($newRel);
        $n = 1;
        while (is_file($newFile)) {
            $newRel = preg_replace('/\.[^.\/]+$/', '-' . $n . '.' . $wanted, $rel);
            $newFile = public_path($newRel);
            $n++;
        }
        if (@rename($file, $newFile)) {
            @chmod($newFile, 0644);
            $updatedPaths[$i] = $newRel;
            $messages[] = "Renamed mismatched file: {$rel} → {$newRel} ({$mime})";
        } else {
            $messages[] = "FAILED rename: {$rel} ({$mime})";
        }
    }

    if ($updatedPaths !== $paths) {
        DB::table('barang_masuk')->where('id', $id)->update([
            'gambar_paths' => json_encode(array_values($updatedPaths), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            'updated_at' => now(),
        ]);
        $paths = $updatedPaths;
        $messages[] = 'Database gambar_paths updated.';
    } else {
        $messages[] = 'No mismatched extensions found to fix.';
    }
}
?><!doctype html>
<html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Barang Masuk Image Debug</title>
<style>body{font-family:system-ui,Arial,sans-serif;margin:24px;color:#172033}.card{border:1px solid #ddd;border-radius:12px;padding:16px;margin:14px 0}code{background:#f3f4f6;padding:2px 5px;border-radius:4px}.ok{color:#047857}.bad{color:#b91c1c}.warn{color:#b45309}img{max-width:220px;max-height:160px;border:1px solid #ddd;border-radius:8px;background:#f8fafc}table{border-collapse:collapse;width:100%;font-size:14px}td,th{border:1px solid #ddd;padding:8px;vertical-align:top}.nowrap{white-space:nowrap}</style></head><body>
<h1>Barang Masuk Image Debug</h1>
<div class="card">
<p>Transaction ID: <code><?= h($id) ?></code></p>
<p>Sumber: <code><?= h($row->sumber ?? '-') ?></code></p>
<p>APP_URL: <code><?= h(config('app.url')) ?></code></p>
<p>Public path: <code><?= h(public_path()) ?></code></p>
<p>Image paths count: <code><?= count($paths) ?></code></p>
<p><a href="?id=<?= $id ?>&fix=1" onclick="return confirm('Rename mismatched image extension and update DB?')">Run safe extension fix</a></p>
<p><a href="?id=<?= $id ?>&clear_missing=1" onclick="return confirm('Remove DB image paths whose files do not exist?')">Clear missing image paths from DB</a></p>
<?php foreach ($messages as $m): ?><p class="warn">● <?= h($m) ?></p><?php endforeach; ?>
</div>

<table><thead><tr><th>#</th><th>DB path / URL</th><th>File check</th><th>Preview</th></tr></thead><tbody>
<?php foreach ($paths as $i => $rel):
    $rel = ltrim((string)$rel, '/');
    $file = public_path($rel);
    $exists = is_file($file);
    $read = $exists && is_readable($file);
    $size = $exists ? filesize($file) : 0;
    $mime = $exists && function_exists('mime_content_type') ? @mime_content_type($file) : null;
    $info = $exists ? @getimagesize($file) : false;
    $head = $exists ? bin2hex((string)@file_get_contents($file, false, null, 0, 12)) : '';
    $url = asset($rel);
    $ext = strtolower(pathinfo($rel, PATHINFO_EXTENSION));
    $wanted = detect_ext_from_mime($mime);
    $mismatch = $wanted && !(($wanted === 'jpg' && in_array($ext, ['jpg','jpeg'], true)) || $wanted === $ext);
?>
<tr>
<td class="nowrap"><?= $i + 1 ?></td>
<td><code><?= h($rel) ?></code><br><a href="<?= h($url) ?>?t=<?= time() ?>" target="_blank"><?= h($url) ?></a></td>
<td>
<div class="<?= $exists ? 'ok' : 'bad' ?>">exists: <?= $exists ? 'yes' : 'NO' ?></div>
<div class="<?= $read ? 'ok' : 'bad' ?>">readable: <?= $read ? 'yes' : 'NO' ?></div>
<div>size: <?= number_format((int)$size) ?> bytes</div>
<div>mime: <code><?= h($mime ?: '-') ?></code></div>
<div>getimagesize: <code><?= $info ? h($info[0] . 'x' . $info[1] . ' / ' . ($info['mime'] ?? '')) : 'FAILED' ?></code></div>
<div>extension: <code><?= h($ext) ?></code> expected: <code><?= h($wanted ?: '-') ?></code></div>
<?php if ($mismatch): ?><div class="bad">Extension/mime mismatch. This can show as alt text on browser/server.</div><?php endif; ?>
<div>first bytes: <code><?= h($head) ?></code></div>
</td>
<td><?php if ($exists): ?><img src="<?= h($url) ?>?t=<?= time() ?>" alt="Gambar transaksi <?= h($row->sumber ?? '') ?>"><?php endif; ?></td>
</tr>
<?php endforeach; ?>
</tbody></table>
<p class="warn"><b>Security:</b> delete after testing: <code>public/image-transaction-debug.php</code></p>
</body></html>
