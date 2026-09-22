<?php
declare(strict_types=1);

/* Deterministic SVG kapak / avatar üretici (internet gerektirmez) */

$seed = isset($_GET['seed']) ? (string)$_GET['seed'] : 'default';
$type = isset($_GET['t']) ? $_GET['t'] : 'content';
$w = isset($_GET['w']) ? max(40, min(800, (int)$_GET['w'])) : (isset($_GET['h']) ? max(40, min(900, (int)$_GET['h'])) : 320);
$h = isset($_GET['h']) ? max(40, min(1000, (int)$_GET['h'])) : 460;
if (!isset($_GET['w'])) $w = 320;
if (!isset($_GET['h'])) $h = 460;
$title = isset($_GET['title']) ? (string)$_GET['title'] : '';
$initials = isset($_GET['text']) ? (string)$_GET['text'] : '';
$contentType = isset($_GET['type']) ? (string)$_GET['type'] : '';

if ($type === 'avatar') {
    $w = $w > 0 ? $w : 96;
    $h = $h > 0 ? $h : 96;
}

$hash = md5($seed);
$hue1 = hexdec(substr($hash, 0, 2)) % 360;
$hue2 = (hexdec(substr($hash, 2, 2)) * 7 + 50) % 360;

$c1 = sprintf('hsl(%d, 48%%, 40%%)', $hue1);
$c2 = sprintf('hsl(%d, 55%%, 22%%)', $hue2);
$accent = sprintf('hsl(%d, 70%%, 65%%)', $hue1);

function esc(string $s): string
{
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

header('Content-Type: image/svg+xml; charset=utf-8');
header('Cache-Control: public, max-age=86400');
header('Vary: Accept-Encoding');

if ($type === 'avatar') {
    $parts = preg_split('/\s+/u', trim($initials)) ?: [];
    $letters = '';
    foreach ($parts as $p) {
        $letters .= mb_substr($p, 0, 1, 'UTF-8');
        if (mb_strlen($letters, 'UTF-8') >= 2) break;
    }
    $letters = $letters !== '' ? $letters : (mb_substr($seed, 0, 1, 'UTF-8') ?: 'K');
    $fs = (int)round($w * 0.34);
    echo '<?xml version="1.0" encoding="UTF-8"?>';
    echo '<svg xmlns="http://www.w3.org/2000/svg" width="' . $w . '" height="' . $h . '" viewBox="0 0 ' . $w . ' ' . $h . '">';
    echo '<defs><linearGradient id="g" x1="0" y1="0" x2="1" y2="1"><stop offset="0%" stop-color="' . $c1 . '"/><stop offset="100%" stop-color="' . $c2 . '"/></linearGradient></defs>';
    echo '<rect width="100%" height="100%" fill="url(#g)"/>';
    echo '<text x="50%" y="54%" dominant-baseline="middle" text-anchor="middle" font-family="Arial, Helvetica, sans-serif" font-weight="bold" font-size="' . $fs . '" fill="#f0f6ff">' . esc($letters) . '</text>';
    echo '</svg>';
    exit;
}

/* İçerik kapağı */
$titleFirst = mb_substr(trim($title), 0, 1, 'UTF-8');
$letter = $titleFirst !== '' ? mb_strtoupper($titleFirst, 'UTF-8') : (mb_substr(strtoupper($seed), 0, 1) ?: 'M');
$fs = $w > 160 ? 24 : 18;
$ls = (int)round($w * 0.55);
$typeLabel = ['movie' => 'FİLM', 'series' => 'DİZİ', 'anime' => 'ANİME'][$contentType] ?? '';

echo '<?xml version="1.0" encoding="UTF-8"?>';
echo '<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" width="' . $w . '" height="' . $h . '" viewBox="0 0 ' . $w . ' ' . $h . '">';
echo '<defs>';
echo '<linearGradient id="g" x1="0" y1="0" x2="1" y2="1"><stop offset="0%" stop-color="' . $c1 . '"/><stop offset="100%" stop-color="' . $c2 . '"/></linearGradient>';
echo '<radialGradient id="glow" cx="0.8" cy="0.15" r="0.9"><stop offset="0%" stop-color="rgba(255,255,255,0.18)"/><stop offset="100%" stop-color="rgba(255,255,255,0)"/></radialGradient>';
echo '</defs>';
echo '<rect width="100%" height="100%" fill="url(#g)"/>';
echo '<rect width="100%" height="100%" fill="url(#glow)"/>';

if ($typeLabel !== '') {
    echo '<g>';
    echo '<rect x="10" y="10" width="' . (mb_strlen($typeLabel) * 9 + 18) . '" height="24" rx="12" fill="rgba(4,12,30,0.55)" stroke="' . $accent . '" stroke-width="1"/>';
    echo '<text x="19" y="26" font-family="Arial, Helvetica, sans-serif" font-size="11" font-weight="bold" fill="' . $accent . '">' . esc($typeLabel) . '</text>';
    echo '</g>';
}

echo '<text x="50%" y="34%" text-anchor="middle" font-family="Arial, Helvetica, sans-serif" font-weight="bold" font-size="' . $fs . '" letter-spacing="' . $ls . '" fill="#ffffff" opacity="0.92">' . esc($letter) . '</text>';

/* Başlık satırlara bölünür */
$maxChars = $w > 160 ? 16 : 10;
$words = preg_split('/\s+/u', trim($title)) ?: [];
$lines = [];
$current = '';
foreach ($words as $word) {
    $test = $current === '' ? $word : $current . ' ' . $word;
    if (mb_strlen($test, 'UTF-8') > $maxChars && $current !== '') {
        $lines[] = $current;
        $current = $word;
    } else {
        $current = $test;
    }
}
if ($current !== '') $lines[] = $current;
$lines = array_slice($lines, 0, 3);
$lineH = $w > 160 ? 34 : 26;
$startY = $h - $lineH * (count($lines)+1) + 30;
if (count($lines) === 1) $startY += $lineH * 0.4;
$tf = $w > 160 ? 21 : 15;

echo '<g>';
foreach ($lines as $i => $line) {
    $y = $startY + $i * $lineH;
    echo '<text x="50%" y="' . $y . '" text-anchor="middle" font-family="Arial, Helvetica, sans-serif" font-weight="bold" font-size="' . $tf . '" fill="#ffffff">' . esc($line) . '</text>';
}
echo '</g>';

echo '<rect x="0" y="' . ($h - 6) . '" width="100%" height="6" fill="' . $accent . '"/>';
echo '</svg>';