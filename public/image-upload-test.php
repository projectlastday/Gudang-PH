<?php
// Temporary diagnostic for image upload/display. DELETE after testing.
error_reporting(E_ALL);
ini_set('display_errors', '1');

$baseDir = __DIR__;
$uploadRel = 'uploads/barang-masuk';
$uploadDir = $baseDir . DIRECTORY_SEPARATOR . $uploadRel;
$messages = [];

if (!is_dir($uploadDir)) {
    $messages[] = ['warn', 'Upload directory did not exist; trying to create it.'];
    @mkdir($uploadDir, 0775, true);
}

$pixelPath = $uploadDir . DIRECTORY_SEPARATOR . '_diagnostic-pixel.png';
if (is_dir($uploadDir) && is_writable($uploadDir)) {
    $pixel = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/p9sAAAAASUVORK5CYII=');
    if (@file_put_contents($pixelPath, $pixel) !== false) {
        $messages[] = ['ok', 'Successfully wrote diagnostic pixel image.'];
    } else {
        $messages[] = ['bad', 'Failed to write diagnostic pixel image.'];
    }
}

$uploadedWebPath = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_FILES['test_image'])) {
        $messages[] = ['bad', 'No file field received. Check form enctype / post_max_size.'];
    } else {
        $f = $_FILES['test_image'];
        $messages[] = ['info', 'Upload error code: ' . (int) $f['error']];
        if ($f['error'] === UPLOAD_ERR_OK) {
            $raw = @file_get_contents($f['tmp_name']);
            $mime = function_exists('mime_content_type') ? @mime_content_type($f['tmp_name']) : ($f['type'] ?? 'unknown');
            $messages[] = ['info', 'Received: ' . htmlspecialchars($f['name']) . ' | ' . number_format((int)$f['size']) . ' bytes | mime: ' . htmlspecialchars((string)$mime)];
            $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION) ?: 'jpg');
            if (!preg_match('/^(jpe?g|png|gif|webp)$/', $ext)) $ext = 'jpg';
            $target = $uploadDir . DIRECTORY_SEPARATOR . 'upload-test-' . date('Ymd-His') . '-' . bin2hex(random_bytes(3)) . '.' . $ext;
            if (@move_uploaded_file($f['tmp_name'], $target)) {
                @chmod($target, 0644);
                $uploadedWebPath = $uploadRel . '/' . basename($target);
                $messages[] = ['ok', 'move_uploaded_file OK: ' . $uploadedWebPath];
                if ($raw !== false && function_exists('imagecreatefromstring')) {
                    $img = @imagecreatefromstring(@file_get_contents($target));
                    $messages[] = $img ? ['ok', 'GD can parse this image.'] : ['bad', 'GD cannot parse this image.'];
                    if ($img) imagedestroy($img);
                }
            } else {
                $messages[] = ['bad', 'move_uploaded_file FAILED. Check folder permission/ownership.'];
            }
        } else {
            $errors = [
                UPLOAD_ERR_INI_SIZE => 'File exceeds upload_max_filesize.',
                UPLOAD_ERR_FORM_SIZE => 'File exceeds MAX_FILE_SIZE.',
                UPLOAD_ERR_PARTIAL => 'Partial upload.',
                UPLOAD_ERR_NO_FILE => 'No file selected.',
                UPLOAD_ERR_NO_TMP_DIR => 'Missing temporary folder.',
                UPLOAD_ERR_CANT_WRITE => 'Cannot write to disk.',
                UPLOAD_ERR_EXTENSION => 'Blocked by PHP extension.',
            ];
            $messages[] = ['bad', $errors[$f['error']] ?? 'Unknown upload error.'];
        }
    }
}

$recent = [];
if (is_dir($uploadDir)) {
    $files = glob($uploadDir . DIRECTORY_SEPARATOR . '*.{jpg,jpeg,png,gif,webp}', GLOB_BRACE) ?: [];
    usort($files, fn($a, $b) => filemtime($b) <=> filemtime($a));
    $recent = array_slice($files, 0, 12);
}

function ini_bytes($val) {
    $val = trim((string)$val); $last = strtolower($val[strlen($val)-1] ?? ''); $num = (float)$val;
    return match($last) { 'g' => $num*1024*1024*1024, 'm' => $num*1024*1024, 'k' => $num*1024, default => $num };
}
?><!doctype html>
<html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Image Upload Test</title>
<style>body{font-family:system-ui,Arial,sans-serif;margin:24px;line-height:1.45;color:#172033}.card{border:1px solid #ddd;border-radius:12px;padding:16px;margin:14px 0}.ok{color:#047857}.bad{color:#b91c1c}.warn{color:#b45309}.info{color:#2563eb}code{background:#f3f4f6;padding:2px 5px;border-radius:4px}.grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(160px,1fr));gap:14px}img{max-width:160px;max-height:120px;border:1px solid #ddd;border-radius:8px;background:#f8fafc}</style></head>
<body>
<h1>Image Upload / Display Test</h1>
<div class="card">
<h2>Environment</h2>
<ul>
<li>PHP: <code><?= PHP_VERSION ?></code></li>
<li>file_uploads: <code><?= ini_get('file_uploads') ?></code></li>
<li>upload_max_filesize: <code><?= ini_get('upload_max_filesize') ?></code></li>
<li>post_max_size: <code><?= ini_get('post_max_size') ?></code></li>
<li>memory_limit: <code><?= ini_get('memory_limit') ?></code></li>
<li>upload_tmp_dir: <code><?= ini_get('upload_tmp_dir') ?: sys_get_temp_dir() ?></code> writable=<code><?= is_writable(ini_get('upload_tmp_dir') ?: sys_get_temp_dir()) ? 'yes' : 'NO' ?></code></li>
<li>GD imagecreatefromstring: <code><?= function_exists('imagecreatefromstring') ? 'yes' : 'NO' ?></code></li>
<li>GD imagewebp: <code><?= function_exists('imagewebp') ? 'yes' : 'NO' ?></code></li>
<li>Target dir: <code><?= htmlspecialchars($uploadDir) ?></code></li>
<li>Target exists: <code><?= is_dir($uploadDir) ? 'yes' : 'NO' ?></code> writable=<code><?= is_writable($uploadDir) ? 'yes' : 'NO' ?></code></li>
</ul>
<?php if (ini_bytes(ini_get('post_max_size')) < ini_bytes(ini_get('upload_max_filesize'))): ?><p class="warn">Warning: post_max_size is smaller than upload_max_filesize.</p><?php endif; ?>
</div>

<div class="card">
<h2>Messages</h2>
<?php foreach ($messages as [$type, $text]): ?><p class="<?= $type ?>">● <?= $text ?></p><?php endforeach; ?>
</div>

<div class="card">
<h2>1x1 Diagnostic Image Display</h2>
<p>If this shows broken/alt text, the public path or web server routing is the problem.</p>
<p>URL: <a href="/<?= $uploadRel ?>/_diagnostic-pixel.png?t=<?= time() ?>" target="_blank">/<?= $uploadRel ?>/_diagnostic-pixel.png</a></p>
<img src="/<?= $uploadRel ?>/_diagnostic-pixel.png?t=<?= time() ?>" alt="diagnostic pixel should display">
</div>

<div class="card">
<h2>Upload Test</h2>
<form method="post" enctype="multipart/form-data">
<input type="file" name="test_image" accept="image/*" required>
<button type="submit">Upload Test Image</button>
</form>
<?php if ($uploadedWebPath): ?>
<p>Uploaded URL: <a href="/<?= htmlspecialchars($uploadedWebPath) ?>?t=<?= time() ?>" target="_blank">/<?= htmlspecialchars($uploadedWebPath) ?></a></p>
<img src="/<?= htmlspecialchars($uploadedWebPath) ?>?t=<?= time() ?>" alt="uploaded test image">
<?php endif; ?>
</div>

<div class="card">
<h2>Recent Images in uploads/barang-masuk</h2>
<div class="grid">
<?php foreach ($recent as $file): $rel = $uploadRel . '/' . basename($file); ?>
<div><img src="/<?= htmlspecialchars($rel) ?>?t=<?= filemtime($file) ?>" alt="<?= htmlspecialchars(basename($file)) ?>"><br><small><?= htmlspecialchars(basename($file)) ?><br><?= number_format(filesize($file)) ?> bytes</small></div>
<?php endforeach; ?>
</div>
</div>

<p class="warn"><b>Security:</b> delete this file after testing: <code>public/image-upload-test.php</code></p>
</body></html>
