<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

/* =========================================================
   Otomatik afiş (poster) çekme sistemi
   - Anime:  Jikan API (bulunamazsa Wikipedia)
   - Film/Dizi: TMDB (API anahtarı tanımlıysa), değilse Wikipedia
   Kaynak: Wikipedia REST v1 (anahtar gerektirmez), resim indirilir
   ve frontend/img/posters/ altına kaydedilir.
   ========================================================= */

function http_get(string $url, int $timeout = 20): ?string
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS => 5,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => $timeout,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_USERAGENT => 'MySort/1.0 (XAMPP Windows; +http://localhost/MySort)',
        CURLOPT_HTTPHEADER => ['Accept: application/json, image/*'],
    ]);
    $body = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($body === false || $body === '' || ($code >= 400 && $code !== 404)) {
        return null;
    }
    return (string)$body;
}

function slugify(string $text): string
{
    $map = [
        'ç' => 'c', 'Ç' => 'c', 'ğ' => 'g', 'Ğ' => 'g', 'ı' => 'i', 'I' => 'i',
        'İ' => 'i', 'ö' => 'o', 'Ö' => 'o', 'ş' => 's', 'Ş' => 's', 'ü' => 'u', 'Ü' => 'u',
    ];
    $text = strtr($text, $map);
    $text = mb_strtolower(trim($text), 'UTF-8');
    $text = preg_replace('/[^a-z0-9]+/u', '-', $text);
    return trim($text ?? '', '-') ?: 'poster';
}

function ensure_poster_dir(): void
{
    if (!is_dir(POSTER_DIR)) {
        @mkdir(POSTER_DIR, 0777, true);
    }
}

/* --- Wikipedia --- */

function wiki_summary_image(string $host, string $title): ?string
{
    $url = 'https://' . $host . '/api/rest_v1/page/summary/' . rawurlencode($title);
    $body = http_get($url, 20);
    if ($body === null) return null;
    $d = json_decode($body, true);
    if (!is_array($d)) return null;
    if (isset($d['originalimage']['source']) && is_string($d['originalimage']['source']) && $d['originalimage']['source'] !== '') {
        return $d['originalimage']['source'];
    }
    if (isset($d['thumbnail']['source']) && is_string($d['thumbnail']['source']) && $d['thumbnail']['source'] !== '') {
        return $d['thumbnail']['source'];
    }
    return null;
}

function wiki_search_top(string $host, string $title): ?string
{
    $url = 'https://' . $host . '/w/api.php?action=query&list=search&srsearch=' . rawurlencode($title)
        . '&format=json&srlimit=5&srnamespace=0';
    $body = http_get($url, 20);
    if ($body === null) return null;
    $d = json_decode($body, true);
    if (!isset($d['query']['search']) || !is_array($d['query']['search'])) return null;

    $normalized = mb_strtolower(trim($title), 'UTF-8');
    foreach ($d['query']['search'] as $r) {
        if (mb_strtolower($r['title'], 'UTF-8') === $normalized) {
            return $r['title'];
        }
    }
    return $d['query']['search'][0]['title'] ?? null;
}

function resolve_wiki_image(string $title): ?string
{
    foreach (['en.wikipedia.org', 'tr.wikipedia.org'] as $host) {
        $img = wiki_summary_image($host, $title);
        if ($img !== null) return $img;
    }
    foreach (['en.wikipedia.org', 'tr.wikipedia.org'] as $host) {
        $found = wiki_search_top($host, $title);
        if ($found !== null && mb_strtolower($found, 'UTF-8') !== mb_strtolower($title, 'UTF-8')) {
            $img = wiki_summary_image($host, $found);
            if ($img !== null) return $img;
        }
    }
    return null;
}

/* --- Jikan & AniList (anime) --- */

function jikan_search_image(string $title): ?string
{
    $url = 'https://api.jikan.moe/v4/anime?q=' . rawurlencode($title) . '&limit=1&sfw=true';
    $body = http_get($url, 8);
    if ($body === null) return null;
    $d = json_decode($body, true);
    if (!isset($d['data'][0]['images']['jpg'])) return null;
    $jpg = $d['data'][0]['images']['jpg'];
    if (!empty($jpg['large_image_url'])) return $jpg['large_image_url'];
    if (!empty($jpg['image_url'])) return $jpg['image_url'];
    return null;
}

function anilist_search_image(string $title): ?string
{
    $query = 'query ($search: String) { Media(search: $search, type: ANIME, sort: POPULARITY_DESC) { coverImage { extraLarge large } } }';
    $payload = json_encode(['query' => $query, 'variables' => ['search' => $title]]);
    $ch = curl_init('https://graphql.anilist.co');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $payload,
        CURLOPT_CONNECTTIMEOUT => 8,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_USERAGENT => 'MySort/1.0 (XAMPP Windows; +http://localhost/MySort)',
        CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Accept: application/json'],
    ]);
    $body = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($body === false || $body === '' || $code >= 400) return null;
    $d = json_decode((string)$body, true);
    $img = $d['data']['Media']['coverImage'] ?? null;
    if (!is_array($img)) return null;
    if (!empty($img['extraLarge'])) return $img['extraLarge'];
    if (!empty($img['large'])) return $img['large'];
    return null;
}

/* --- TMDB (film/dizi) --- */

function tmdb_search_image(string $title): ?string
{
    if (TMDB_API_KEY === '') return null;
    $url = 'https://api.themoviedb.org/3/search/multi?api_key=' . urlencode(TMDB_API_KEY)
        . '&query=' . rawurlencode($title) . '&language=tr-TR';
    $body = http_get($url, 20);
    if ($body === null) return null;
    $d = json_decode($body, true);
    if (!isset($d['results']) || !is_array($d['results'])) return null;
    foreach ($d['results'] as $r) {
        if (!empty($r['poster_path'])) {
            return 'https://image.tmdb.org/t/p/w500' . $r['poster_path'];
        }
    }
    return null;
}

/* --- TVMaze (dizi + anime) --- */

function tvmaze_search_image(string $title): ?string
{
    $url = 'https://api.tvmaze.com/singlesearch/shows?q=' . rawurlencode($title);
    $body = http_get($url, 15);
    if ($body === null) return null;
    $d = json_decode($body, true);
    if (!is_array($d)) return null;
    if (!empty($d['image']['original'])) return $d['image']['original'];
    if (!empty($d['image']['medium'])) return $d['image']['medium'];
    return null;
}

function resolve_poster_url(string $type, string $title): ?string
{
    if ($type === 'movie') {
        $img = tmdb_search_image($title);
        if ($img !== null) return $img;
        return resolve_wiki_image($title);
    }

    /* series ve anime */
    if ($type === 'anime') {
        $img = jikan_search_image($title);
        if ($img !== null) return $img;
        $img = anilist_search_image($title);
        if ($img !== null) return $img;
    }
    $img = tvmaze_search_image($title);
    if ($img !== null) return $img;

    $img = tmdb_search_image($title);
    if ($img !== null) return $img;

    return resolve_wiki_image($title);
}

/* --- İndirme + kayıt --- */

function download_poster(string $url, string $filename): bool
{
    ensure_poster_dir();
    $dest = POSTER_DIR . DIRECTORY_SEPARATOR . $filename;
    $bin = http_get($url, 30);
    if ($bin === null || $bin === '') return false;
    if (strpos($bin, "<?xml") !== false || strpos($bin, '<svg') !== false) {
        return false;
    }
    if (@getimagesizefromstring($bin) === false) {
        return false;
    }
    return file_put_contents($dest, $bin) !== false;
}

function fetch_poster_for_content(PDO $pdo, int $contentId, bool $force = false): array
{
    $stmt = $pdo->prepare('SELECT content_id, title, type, poster_path FROM content WHERE content_id = ?');
    $stmt->execute([$contentId]);
    $row = $stmt->fetch();
    if (!$row) {
        return ['found' => false, 'error' => 'İçerik bulunamadı.'];
    }

    if (!$force && $row['poster_path'] !== '' && file_exists(POSTER_DIR . '/' . basename($row['poster_path']))) {
        return ['found' => true, 'poster_path' => $row['poster_path'], 'cached' => true, 'content_id' => (int)$row['content_id']];
    }

    $title = $row['title'];
    $url = resolve_poster_url($row['type'], $title);
    if ($url === null) {
        return ['found' => false, 'error' => 'Bu içerik için afiş kaynağı bulunamadı.'];
    }

    $filename = slugify($title) . '-' . (int)$row['content_id'] . '.jpg';
    if (!download_poster($url, $filename)) {
        return ['found' => false, 'error' => 'Görsel indirilemedi veya geçerli bir resim değil.'];
    }

    $path = POSTER_URL_BASE . '/' . $filename;
    $upd = $pdo->prepare('UPDATE content SET poster_path = ? WHERE content_id = ?');
    $upd->execute([$path, $contentId]);

    return [
        'found' => true,
        'poster_path' => $path,
        'content_id' => (int)$row['content_id'],
        'title' => $title,
        'source' => $url,
    ];
}

/* --- Doğrudan çağrıldığında HTTP işlemleri (admin yetkisiyle) --- */

if (basename($_SERVER['SCRIPT_NAME'] ?? '') === 'poster.php') {

    $action = isset($_GET['action']) ? $_GET['action'] : '';
    $method = $_SERVER['REQUEST_METHOD'];

    switch ($action) {
        case 'fetch':
            require_admin();
            if ($method !== 'POST') json_error('Geçersiz istek yöntemi.', 405);
            $contentId = (int)post('content_id');
            if ($contentId <= 0) json_error('İçerik bulunamadı.', 404);
            $force = post('force', '0') === '1';
            $res = fetch_poster_for_content($pdo, $contentId, $force);
            json_out($res, $res['found'] ? 200 : 404);

        case 'all':
            require_admin();
            set_time_limit(0);

            $stmt = $pdo->prepare('SELECT content_id FROM content WHERE poster_path = "" ORDER BY content_id');
            $stmt->execute();
            $rows = $stmt->fetchAll();

            $completed = [];
            $failed = [];
            foreach ($rows as $r) {
                $id = (int)$r['content_id'];
                $res = fetch_poster_for_content($pdo, $id);
                if ($res['found']) {
                    $completed[] = $res;
                } else {
                    $failed[] = ['content_id' => $id, 'error' => $res['error'] ?? 'Bilinmeyen hata'];
                }
                usleep(350000);
            }

            json_out([
                'message' => 'Poster çekme tamamlandı. Tamamlanan: ' . count($completed) . ', Hata: ' . count($failed),
                'completed' => $completed,
                'failed' => $failed,
            ]);

        default:
            json_error('Geçersiz işlem.', 404);
    }
}