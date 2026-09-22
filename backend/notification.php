<?php
require __DIR__ . '/config.php';

$action = isset($_GET['action']) ? $_GET['action'] : '';
$method = $_SERVER['REQUEST_METHOD'];

switch ($action) {
    case 'list':
        $userId = require_auth();
        $stmt = $pdo->prepare(
            'SELECT n.notification_id, n.notification_type, n.read_status, n.date,
                    u.user_id, u.user_name, u.user_surname, u.profile_photo
             FROM notification n
             LEFT JOIN user u ON u.user_id = n.sender_id
             WHERE n.recipient_id = ?
             ORDER BY n.date DESC LIMIT 50'
        );
        $stmt->execute([$userId]);
        $notifications = array_map(function ($n) {
            return [
                'notification_id' => (int)$n['notification_id'],
                'type' => $n['notification_type'],
                'read_status' => (int)$n['read_status'],
                'date' => $n['date'],
                'sender' => $n['user_id'] ? public_user($n) : null,
            ];
        }, $stmt->fetchAll());
        json_out(['notifications' => $notifications]);

    case 'unread':
        $userId = require_auth();
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM notification WHERE recipient_id = ? AND read_status = 0');
        $stmt->execute([$userId]);
        json_out(['count' => (int)$stmt->fetchColumn()]);

    case 'markread':
        $userId = require_auth();
        if ($method !== 'POST') json_error('Geçersiz istek yöntemi.', 405);

        $notifId = (int)post('notification_id');
        if ($notifId > 0) {
            $pdo->prepare('UPDATE notification SET read_status = 1 WHERE notification_id = ? AND recipient_id = ?')
                ->execute([$notifId, $userId]);
        } else {
            $pdo->prepare('UPDATE notification SET read_status = 1 WHERE recipient_id = ? AND read_status = 0')
                ->execute([$userId]);
        }
        json_out(['message' => 'Bildirimler okundu olarak işaretlendi.']);

    default:
        json_error('Geçersiz işlem.', 404);
}