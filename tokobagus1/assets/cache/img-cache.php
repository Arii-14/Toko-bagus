<?php
// =============================================================================
// assets/cache/img-cache.php — proxy thumbnail foto produk
// Header cache 1 tahun agar foto tidak hilang saat refresh, cepat di HP Android.
// =============================================================================

$src = ltrim((string)($_GET['src'] ?? ''), '/');
$w   = max(20, min(1600, (int)($_GET['w'] ?? 60)));
$q   = max(40, min(95, (int)($_GET['q'] ?? 85)));

if ($src === '') {
    http_response_code(400);
    exit;
}

$root = __DIR__ . '/../..'; // project root
$assetsReal = realpath($root . '/assets');

/* ---------- Resolusi path file sumber foto (coba beberapa pola) ---------- */
$candidates = [
    $root . DIRECTORY_SEPARATOR . $src,
    $root . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . ltrim($src, 'assets/'),
    $root . DIRECTORY_SEPARATOR . ltrim($src, '/'),
];
$srcReal = null;
if ($assetsReal) {
    foreach ($candidates as $cand) {
        $r = realpath($cand);
        if ($r && strpos($r, $assetsReal . DIRECTORY_SEPARATOR) === 0) {
            $srcReal = $r;
            break;
        }
    }
}

/* ---------- Jika file sumber tidak ditemukan, sajikan placeholder SVG ---------- */
if (!$srcReal || !is_file($srcReal)) {
    $label = urlencode(basename($src) ?: 'produk');
    header('Content-Type: image/svg+xml');
    header('Cache-Control: public, max-age=31536000, immutable');
    header('Expires: ' . gmdate('D, d M Y H:i:s T', time() + 31536000));
    echo "<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 200 200'>"
       ."<rect width='200' height='200' fill='#e2e8f0'/>"
       ."<text x='100' y='105' font-size='34' font-family='Arial' fill='#94a3b8' text-anchor='middle'>Foto kosong</text>"
       ."<text x='100' y='145' font-size='14' font-family='Arial' fill='#cbd5e1' text-anchor='middle'>".htmlspecialchars($label)."</text>"
       ."</svg>";
    exit;
}

/* ---------- Buat thumbnail cache (JPEG) ---------- */
$cacheDir = $root . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'cache' . DIRECTORY_SEPARATOR . 'thumbs';
if (!is_dir($cacheDir)) {
    @mkdir($cacheDir, 0755, true);
}

$cacheKey = md5($src . '|' . $w . '|' . $q) . '.jpg';
$cacheFile = $cacheDir . DIRECTORY_SEPARATOR . $cacheKey;

$srcMtime = (int)filemtime($srcReal);
$needRegen = !is_file($cacheFile) || (int)filemtime($cacheFile) < $srcMtime;

if ($needRegen && function_exists('imagecreatetruecolor')) {
    $info = @getimagesize($srcReal);
    if ($info) {
        [$sw, $sh] = [(int)$info[0], (int)$info[1]];
        $scale = $w / $sw;
        if ($scale >= 1 && $sw <= $w) {
            $tw = $sw; $th = $sh;
        } else {
            $tw = $w; $th = max(1, (int)round($sh * $scale));
        }
        $imIn = null;
        switch ($info['mime']) {
            case 'image/jpeg': $imIn = @imagecreatefromjpeg($srcReal); break;
            case 'image/png':  $imIn = @imagecreatefrompng($srcReal);  break;
            case 'image/webp': $imIn = @imagecreatefromwebp($srcReal); break;
        }
        if ($imIn) {
            $imOut = @imagecreatetruecolor($tw, $th);
            if ($imOut) {
                imagealphablending($imOut, false);
                imagesavealpha($imOut, true);
                $bg = imagecolorallocate($imOut, 255, 255, 255);
                imagefill($imOut, 0, 0, $bg);
                imagecopyresampled($imOut, $imIn, 0, 0, 0, 0, $tw, $th, $sw, $sh);
                @imagejpeg($imOut, $cacheFile, $q);
                imagedestroy($imOut);
            }
            imagedestroy($imIn);
        }
        if (is_file($cacheFile)) {
            touch($cacheFile, $srcMtime);
        }
    }
}

/* ---------- Fallback: kalau thumbnail gagal dibuat, sajikan file asli ---------- */
$serveFile = is_file($cacheFile) ? $cacheFile : $srcReal;
$ct = 'image/jpeg';
$etag = '"' . md5_file($serveFile) . '"';
$lm   = gmdate('D, d M Y H:i:s T', $srcMtime);

header('Content-Type: ' . $ct);
header('Cache-Control: public, max-age=31536000, immutable');
header('Expires: ' . gmdate('D, d M Y H:i:s T', time() + 31536000));
header('Last-Modified: ' . $lm);
header('ETag: ' . $etag);
header('Content-Length: ' . filesize($serveFile));

/* Dukung 304 Not Modified */
if (isset($_SERVER['HTTP_IF_NONE_MATCH']) && stripslashes($_SERVER['HTTP_IF_NONE_MATCH']) === $etag) {
    http_response_code(304);
    header_remove('Content-Type');
    header_remove('Content-Length');
    exit;
}
if (isset($_SERVER['HTTP_IF_MODIFIED_SINCE']) && strtotime($_SERVER['HTTP_IF_MODIFIED_SINCE']) >= $srcMtime) {
    http_response_code(304);
    header_remove('Content-Type');
    header_remove('Content-Length');
    exit;
}

readfile($serveFile);
exit;
