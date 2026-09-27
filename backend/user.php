<?php
require __DIR__ . '/config.php';

$action = isset($_GET['action']) ? $_GET['action'] : '';
$method = $_SERVER['REQUEST_METHOD'];

switch ($action) {
    case 'get':
        $target = (int)get_param('user_id');
        if ($target <= 0) json_error('Kullanıcı bulunamadı.', 404);

        $stmt = $pdo->prepare(
            'SELECT user_id, user_name, user_surname, email, profile_photo, registration_date
             FROM user WHERE user_id = ?'
        );
        $stmt->execute([$target]);
        $user = $stmt->fetch();
        if (!$user) json_error('Kullanıcı bulunamadı.', 404);

        $stats = [
            'lists' => (int)$pdo->query('SELECT COUNT(*) FROM list WHERE user_id = ' . $target)->fetchColumn(),
            'public_lists' => (int)$pdo->query("SELECT COUNT(*) FROM list WHERE user_id = $target AND privacy_status = 'public'")->fetchColumn(),
            'followers' => (int)$pdo->query("SELECT COUNT(*) FROM follow WHERE followed_id = $target AND status = 'approved'")->fetchColumn(),
            'following' => (int)$pdo->query("SELECT COUNT(*) FROM follow WHERE follower_id = $target AND status = 'approved'")->fetchColumn(),
            'reviews' => (int)$pdo->query('SELECT COUNT(*) FROM review WHERE user_id = ' . $target)->fetchColumn(),
        ];

        $me = current_user_id();
        $followRelation = null;
        if ($me && $me !== $target) {
            $stmt = $pdo->prepare(
                'SELECT follow_id, status, follower_id FROM follow
                 WHERE (follower_id = ? AND followed_id = ?) OR (follower_id = ? AND followed_id = ?)'
            );
            $stmt->execute([$me, $target, $target, $me]);
            $row = $stmt->fetch();
            if ($row) {
                $followRelation = [
                    'follow_id' => (int)$row['follow_id'],
                    'status' => $row['status'],
                    'is_me_following' => (int)$row['follower_id'] === $me,
                ];
            }
        }

        $followers = [];
        $stmt = $pdo->prepare(
            'SELECT u.user_id, u.user_name, u.user_surname, u.profile_photo
             FROM follow f JOIN user u ON u.user_id = f.follower_id
             WHERE f.followed_id = ? AND f.status = "approved" ORDER BY f.date DESC LIMIT 50'
        );
        $stmt->execute([$target]);
        foreach ($stmt->fetchAll() as $row) $followers[] = public_user($row);

        $following = [];
        $stmt = $pdo->prepare(
            'SELECT u.user_id, u.user_name, u.user_surname, u.profile_photo
             FROM follow f JOIN user u ON u.user_id = f.followed_id
             WHERE f.follower_id = ? AND f.status = "approved" ORDER BY f.date DESC LIMIT 50'
        );
        $stmt->execute([$target]);
        foreach ($stmt->fetchAll() as $row) $following[] = public_user($row);

        json_out([
            'user' => [
                'user_id' => (int)$user['user_id'],
                'user_name' => $user['user_name'],
                'user_surname' => $user['user_surname'],
                'profile_photo' => $user['profile_photo'],
                'registration_date' => $user['registration_date'],
            ],
            'stats' => $stats,
            'is_me' => $me !== null && $me === $target,
            'follow_relation' => $followRelation,
            'followers' => $followers,
            'following' => $following,
        ]);

    case 'reviews':
        $target = (int)get_param('user_id');
        $stmt = $pdo->prepare(
            'SELECT r.review_id, r.rating, r.review_text, r.created_at,
                    c.content_id, c.title, c.type, c.cover_image, c.poster_path
             FROM review r JOIN content c ON c.content_id = r.content_id
             WHERE r.user_id = ?
             ORDER BY r.created_at DESC LIMIT 50'
        );
        $stmt->execute([$target]);
        $reviews = array_map(function ($rv) {
            return [
                'review_id' => (int)$rv['review_id'],
                'rating' => (int)$rv['rating'],
                'review_text' => $rv['review_text'],
                'created_at' => $rv['created_at'],
                'content_id' => (int)$rv['content_id'],
                'title' => $rv['title'],
                'type' => $rv['type'],
                'cover_image' => $rv['cover_image'],
                'poster_path' => $rv['poster_path'] ?? '',
            ];
        }, $stmt->fetchAll());
        json_out(['reviews' => $reviews]);

    case 'search':
        $q = get_param('q');
        if ($q === '') json_out(['users' => []]);
        $stmt = $pdo->prepare(
            'SELECT user_id, user_name, user_surname, profile_photo, registration_date
             FROM user
             WHERE user_name LIKE ? OR user_surname LIKE ?
               OR CONCAT(user_name, " ", user_surname) LIKE ?
             ORDER BY user_name LIMIT 20'
        );
        $like = '%' . $q . '%';
        $stmt->execute([$like, $like, $like]);
        json_out(['users' => array_map('public_user', $stmt->fetchAll())]);

    case 'follow':
        $userId = require_auth();
        if ($method !== 'POST') json_error('Geçersiz istek yöntemi.', 405);

        $target = (int)post('user_id');
        if ($target === $userId) json_error('Kendinizi takip edemezsiniz.');
        if ($target <= 0) json_error('Kullanıcı bulunamadı.', 404);

        $stmt = $pdo->prepare('SELECT user_id FROM user WHERE user_id = ?');
        $stmt->execute([$target]);
        if (!$stmt->fetch()) json_error('Kullanıcı bulunamadı.', 404);

        $stmt = $pdo->prepare(
            'SELECT follow_id, status FROM follow
             WHERE follower_id = ? AND followed_id = ?'
        );
        $stmt->execute([$userId, $target]);
        $existing = $stmt->fetch();
        if ($existing) {
            json_out(['message' => 'Takip isteği zaten gönderilmiş.', 'status' => $existing['status']]);
        }

        $stmt = $pdo->prepare(
            'INSERT INTO follow (follower_id, followed_id, status, date) VALUES (?, ?, "pending", NOW())'
        );
        $stmt->execute([$userId, $target]);
        notify_user($pdo, $target, $userId, 'follow_request');
        json_out(['message' => 'Takip isteği gönderildi.', 'status' => 'pending'], 201);

    case 'unfollow':
        $userId = require_auth();
        if ($method !== 'POST') json_error('Geçersiz istek yöntemi.', 405);

        $target = (int)post('user_id');
        $pdo->prepare('DELETE FROM follow WHERE follower_id = ? AND followed_id = ?')
            ->execute([$userId, $target]);
        $pdo->prepare('DELETE FROM notification WHERE sender_id = ? AND recipient_id = ? AND notification_type = "follow_request"')
            ->execute([$userId, $target]);
        json_out(['message' => 'Takip bırakıldı.']);

    case 'followrequests':
        $userId = require_auth();
        $stmt = $pdo->prepare(
            'SELECT f.follow_id, f.status, f.date, u.user_id, u.user_name, u.user_surname, u.profile_photo
             FROM follow f JOIN user u ON u.user_id = f.follower_id
             WHERE f.followed_id = ? AND f.status = "pending"
             ORDER BY f.date DESC'
        );
        $stmt->execute([$userId]);
        json_out(['requests' => array_map(function ($r) {
            return [
                'follow_id' => (int)$r['follow_id'],
                'status' => $r['status'],
                'date' => $r['date'],
                'user' => public_user($r),
            ];
        }, $stmt->fetchAll())]);

    case 'respondfollow':
        $userId = require_auth();
        if ($method !== 'POST') json_error('Geçersiz istek yöntemi.', 405);

        $followId = (int)post('follow_id');
        $status = post('status');
        if (!in_array($status, ['approved', 'rejected'], true)) json_error('Geçersiz durum.');

        $stmt = $pdo->prepare(
            'SELECT follow_id, follower_id FROM follow WHERE follow_id = ? AND followed_id = ? AND status = "pending"'
        );
        $stmt->execute([$followId, $userId]);
        $row = $stmt->fetch();
        if (!$row) json_error('Takip isteği bulunamadı.', 404);

        $pdo->prepare('UPDATE follow SET status = ? WHERE follow_id = ?')->execute([$status, $followId]);
        notify_user($pdo, (int)$row['follower_id'], $userId, $status === 'approved' ? 'follow_approved' : 'follow_rejected');
        json_out(['message' => $status === 'approved' ? 'Takip isteği onaylandı.' : 'Takip isteği reddedildi.']);

    case 'block':
        $userId = require_auth();
        if ($method !== 'POST') json_error('Geçersiz istek yöntemi.', 405);

        $target = (int)post('user_id');
        if ($target === $userId) json_error('Kendinizi engelleyemezsiniz.');
        if ($target <= 0) json_error('Kullanıcı bulunamadı.', 404);

        $pdo->prepare('DELETE FROM follow WHERE (follower_id = ? AND followed_id = ?) OR (follower_id = ? AND followed_id = ?)')
            ->execute([$userId, $target, $target, $userId]);
        $pdo->prepare('INSERT INTO block (blocker_id, blocked_id, date) VALUES (?, ?, NOW())')
            ->execute([$userId, $target]);
        json_out(['message' => 'Kullanıcı engellendi.']);

    case 'unblock':
        $userId = require_auth();
        if ($method !== 'POST') json_error('Geçersiz istek yöntemi.', 405);

        $target = (int)post('user_id');
        $pdo->prepare('DELETE FROM block WHERE blocker_id = ? AND blocked_id = ?')->execute([$userId, $target]);
        json_out(['message' => 'Engel kaldırıldı.']);

    default:
        json_error('Geçersiz işlem.', 404);
}