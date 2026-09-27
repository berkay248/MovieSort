<?php
require __DIR__ . '/config.php';

$action = isset($_GET['action']) ? $_GET['action'] : '';

switch ($action) {
    case 'list':
        $target = (int)get_param('user_id');
        if ($target <= 0) json_error('Kullanıcı bulunamadı.', 404);

        $stmt = $pdo->prepare(
            'SELECT a.activity_id, a.action_type, a.date,
                    c.content_id, c.title, c.type, c.cover_image, c.poster_path
             FROM activity a
             LEFT JOIN content c ON c.content_id = a.content_id
             WHERE a.user_id = ?
             ORDER BY a.date DESC, a.activity_id DESC LIMIT 50'
        );
        $stmt->execute([$target]);
        $activities = array_map(function ($a) {
            return [
                'activity_id' => (int)$a['activity_id'],
                'action_type' => $a['action_type'],
                'date' => $a['date'],
                'content_id' => $a['content_id'] !== null ? (int)$a['content_id'] : null,
                'title' => $a['title'],
                'type' => $a['type'],
                'cover_image' => $a['cover_image'],
                'poster_path' => $a['poster_path'] ?? '',
            ];
        }, $stmt->fetchAll());
        json_out(['activities' => $activities]);

    default:
        json_error('Geçersiz işlem.', 404);
}