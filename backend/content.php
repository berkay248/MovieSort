<?php
require __DIR__ . '/config.php';

$action = isset($_GET['action']) ? $_GET['action'] : '';
$method = $_SERVER['REQUEST_METHOD'];

function all_genres(PDO $pdo): array
{
    $rows = $pdo->query('SELECT DISTINCT genre FROM content ORDER BY genre')->fetchAll();
    return array_map(fn($r) => $r['genre'], $rows);
}

switch ($action) {
    case 'list':
        $type = get_param('type');
        $genre = get_param('genre');
        $q = get_param('q');
        $types = ['movie', 'series', 'anime'];
        if ($type !== '' && !in_array($type, $types, true)) {
            json_error('Geçersiz tür.');
        }

        $sql = 'SELECT c.*, AVG(r.rating) AS avg_rating, COUNT(r.review_id) AS review_count
                FROM content c
                LEFT JOIN review r ON r.content_id = c.content_id
                WHERE 1=1';
        $params = [];
        if ($type !== '') {
            $sql .= ' AND c.type = ?';
            $params[] = $type;
        }
        if ($genre !== '') {
            $sql .= ' AND c.genre = ?';
            $params[] = $genre;
        }
        if ($q !== '') {
            $sql .= ' AND c.title LIKE ?';
            $params[] = '%' . $q . '%';
        }
        $sql .= ' GROUP BY c.content_id ORDER BY c.title ASC';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $items = array_map('content_shape', $stmt->fetchAll());

        json_out([
            'contents' => $items,
            'genres' => all_genres($pdo),
            'types' => $types,
            'count' => count($items),
        ]);

    case 'get':
        $id = (int)get_param('id');
        if ($id <= 0) json_error('İçerik bulunamadı.', 404);

        $stmt = $pdo->prepare(
            'SELECT c.*, AVG(r.rating) AS avg_rating, COUNT(r.review_id) AS review_count
             FROM content c
             LEFT JOIN review r ON r.content_id = c.content_id
             WHERE c.content_id = ?
             GROUP BY c.content_id'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if (!$row) json_error('İçerik bulunamadı.', 404);

        $content = content_shape($row);

        $stmt = $pdo->prepare(
            'SELECT r.review_id, r.rating, r.review_text, r.created_at,
                    u.user_id, u.user_name, u.user_surname, u.profile_photo
             FROM review r
             JOIN user u ON u.user_id = r.user_id
             WHERE r.content_id = ?
             ORDER BY r.created_at DESC'
        );
        $stmt->execute([$id]);
        $reviews = array_map(function ($rv) {
            return [
                'review_id' => (int)$rv['review_id'],
                'rating' => (int)$rv['rating'],
                'review_text' => $rv['review_text'],
                'created_at' => $rv['created_at'],
                'user' => public_user($rv),
            ];
        }, $stmt->fetchAll());

        $myReview = null;
        if (current_user_id()) {
            $stmt = $pdo->prepare(
                'SELECT review_id, rating, review_text FROM review WHERE content_id = ? AND user_id = ?'
            );
            $stmt->execute([$id, current_user_id()]);
            $mr = $stmt->fetch();
            if ($mr) {
                $myReview = [
                    'review_id' => (int)$mr['review_id'],
                    'rating' => (int)$mr['rating'],
                    'review_text' => $mr['review_text'],
                ];
            }
        }

        json_out(['content' => $content, 'reviews' => $reviews, 'my_review' => $myReview]);

    default:
        json_error('Geçersiz işlem.', 404);
}