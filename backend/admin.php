<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/poster.php';

$action = isset($_GET['action']) ? $_GET['action'] : '';
$method = $_SERVER['REQUEST_METHOD'];

switch ($action) {

    case 'stats':
        require_admin();
        $stats = [
            'total' => (int)$pdo->query('SELECT COUNT(*) FROM content')->fetchColumn(),
            'movie' => (int)$pdo->query("SELECT COUNT(*) FROM content WHERE type = 'movie'")->fetchColumn(),
            'series' => (int)$pdo->query("SELECT COUNT(*) FROM content WHERE type = 'series'")->fetchColumn(),
            'anime' => (int)$pdo->query("SELECT COUNT(*) FROM content WHERE type = 'anime'")->fetchColumn(),
            'with_poster' => (int)$pdo->query('SELECT COUNT(*) FROM content WHERE poster_path <> ""')->fetchColumn(),
            'without_poster' => (int)$pdo->query('SELECT COUNT(*) FROM content WHERE poster_path = ""')->fetchColumn(),
        ];
        json_out(['stats' => $stats]);

    case 'contents':
        require_admin();
        $q = get_param('q');
        $type = get_param('type');
        $sql = 'SELECT c.*, IFNULL(AVG(r.rating), 0) AS avg_rating, COUNT(r.review_id) AS review_count
                FROM content c
                LEFT JOIN review r ON r.content_id = c.content_id
                WHERE 1=1';
        $params = [];
        if ($q !== '') {
            $sql .= ' AND (c.title LIKE ? OR c.genre LIKE ?)';
            $params[] = '%' . $q . '%';
            $params[] = '%' . $q . '%';
        }
        if ($type !== '' && in_array($type, ['movie', 'series', 'anime'], true)) {
            $sql .= ' AND c.type = ?';
            $params[] = $type;
        }
        $sql .= ' GROUP BY c.content_id ORDER BY c.content_id DESC';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $items = [];
        foreach ($stmt->fetchAll() as $row) {
            $c = content_shape($row);
            $c['avg_rating'] = $row['avg_rating'] !== null ? round((float)$row['avg_rating'], 1) : null;
            $c['has_poster'] = $row['poster_path'] !== '' && file_exists(POSTER_DIR . '/' . basename($row['poster_path']));
            $items[] = $c;
        }
        json_out(['contents' => $items, 'count' => count($items)]);

    case 'add':
        require_admin();
        if ($method !== 'POST') json_error('Geçersiz istek yöntemi.', 405);

        $title = post('title');
        $type = post('type');
        $genre = post('genre');
        $releaseYear = (int)post('release_year');
        $summary = post('summary');
        $fetchPoster = post('fetch_poster', '0') === '1';

        if ($title === '' || mb_strlen($title, 'UTF-8') > 255) json_error('Geçerli bir başlık girin.');
        if (!in_array($type, ['movie', 'series', 'anime'], true)) json_error('Geçersiz tür.');
        if ($genre === '' || mb_strlen($genre, 'UTF-8') > 100) json_error('Geçerli bir tür girin.');
        if ($releaseYear < 1900 || $releaseYear > 2100) json_error('Geçerli bir yıl girin.');
        if ($summary === '' || mb_strlen($summary, 'UTF-8') > 20000) json_error('Geçerli bir özet girin.');

        $stmt = $pdo->prepare(
            'INSERT INTO content (title, type, genre, release_year, summary, cover_image, poster_path)
             VALUES (?, ?, ?, ?, ?, ?, "")'
        );
        $stmt->execute([$title, $type, $genre, $releaseYear, $summary, slugify($title)]);
        $contentId = (int)$pdo->lastInsertId();

        $content = [
            'content_id' => $contentId,
            'title' => $title,
            'type' => $type,
            'genre' => $genre,
            'release_year' => (string)$releaseYear,
            'summary' => $summary,
            'cover_image' => slugify($title),
            'poster_path' => '',
            'avg_rating' => null,
            'review_count' => 0,
        ];

        $posterResult = null;
        if ($fetchPoster) {
            $posterResult = fetch_poster_for_content($pdo, $contentId);
            if ($posterResult['found']) {
                $content['poster_path'] = $posterResult['poster_path'];
            }
        }

        if ($posterResult && $posterResult['found']) {
            json_out(['message' => 'İçerik eklendi ve afişi indirildi.', 'content' => $content, 'poster' => $posterResult], 201);
        }
        if ($posterResult && !$posterResult['found']) {
            json_out(['message' => "İçerik eklendi ancak afiş bulunamadı: " . ($posterResult['error'] ?? ''), 'content' => $content, 'poster' => $posterResult], 201);
        }
        json_out(['message' => 'İçerik eklendi.', 'content' => $content], 201);

    case 'edit':
        require_admin();
        if ($method !== 'POST') json_error('Geçersiz istek yöntemi.', 405);

        $contentId = (int)post('content_id');
        $title = post('title');
        $type = post('type');
        $genre = post('genre');
        $releaseYear = (int)post('release_year');
        $summary = post('summary');

        $stmt = $pdo->prepare('SELECT content_id FROM content WHERE content_id = ?');
        $stmt->execute([$contentId]);
        if (!$stmt->fetch()) json_error('İçerik bulunamadı.', 404);

        if ($title === '' || mb_strlen($title, 'UTF-8') > 255) json_error('Geçerli bir başlık girin.');
        if (!in_array($type, ['movie', 'series', 'anime'], true)) json_error('Geçersiz tür.');
        if ($genre === '' || mb_strlen($genre, 'UTF-8') > 100) json_error('Geçerli bir tür girin.');
        if ($releaseYear < 1900 || $releaseYear > 2100) json_error('Geçerli bir yıl girin.');
        if ($summary === '' || mb_strlen($summary, 'UTF-8') > 20000) json_error('Geçerli bir özet girin.');

        $stmt = $pdo->prepare(
            'UPDATE content SET title = ?, type = ?, genre = ?, release_year = ?, summary = ?, cover_image = ?
             WHERE content_id = ?'
        );
        $stmt->execute([$title, $type, $genre, $releaseYear, $summary, slugify($title), $contentId]);

        json_out(['message' => 'İçerik güncellendi.', 'content_id' => $contentId]);

    case 'delete':
        require_admin();
        if ($method !== 'POST') json_error('Geçersiz istek yöntemi.', 405);

        $contentId = (int)post('content_id');
        $stmt = $pdo->prepare('SELECT poster_path FROM content WHERE content_id = ?');
        $stmt->execute([$contentId]);
        $row = $stmt->fetch();
        if (!$row) json_error('İçerik bulunamadı.', 404);

        if ($row['poster_path'] !== '') {
            $file = POSTER_DIR . '/' . basename($row['poster_path']);
            if (is_file($file)) @unlink($file);
        }
        $pdo->prepare('DELETE FROM content WHERE content_id = ?')->execute([$contentId]);
        json_out(['message' => 'İçerik silindi.']);

    case 'fetch_poster':
        require_admin();
        if ($method !== 'POST') json_error('Geçersiz istek yöntemi.', 405);

        $contentId = (int)post('content_id');
        if ($contentId <= 0) json_error('İçerik bulunamadı.', 404);
        $force = post('force', '0') === '1';
        $res = fetch_poster_for_content($pdo, $contentId, $force);
        json_out($res, $res['found'] ? 200 : 404);

    case 'fetch_all':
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
            usleep(300000);
        }

        json_out([
            'message' => 'Poster çekme tamamlandı. Tamamlanan: ' . count($completed) . ', Hata: ' . count($failed),
            'completed' => $completed,
            'failed' => $failed,
        ]);

    default:
        json_error('Geçersiz işlem.', 404);
}