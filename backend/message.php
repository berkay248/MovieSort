<?php
require __DIR__ . '/config.php';

$action = isset($_GET['action']) ? $_GET['action'] : '';
$method = $_SERVER['REQUEST_METHOD'];

switch ($action) {
    case 'conversations':
        $userId = require_auth();
        $stmt = $pdo->prepare(
            'SELECT
                u.user_id, u.user_name, u.user_surname, u.profile_photo,
                (SELECT message_text FROM message m WHERE (m.sender_id = u.user_id AND m.receiver_id = ?) OR (m.sender_id = ? AND m.receiver_id = u.user_id)
                 ORDER BY m.sent_at DESC LIMIT 1) AS last_message,
                (SELECT sent_at FROM message m WHERE (m.sender_id = u.user_id AND m.receiver_id = ?) OR (m.sender_id = ? AND m.receiver_id = u.user_id)
                 ORDER BY m.sent_at DESC LIMIT 1) AS last_date,
                (SELECT COUNT(*) FROM message m WHERE m.sender_id = u.user_id AND m.receiver_id = ? AND m.read_status = 0) AS unread
             FROM (
                SELECT DISTINCT sender_id AS uid FROM message WHERE receiver_id = ?
                UNION
                SELECT DISTINCT receiver_id AS uid FROM message WHERE sender_id = ?
             ) t
             JOIN user u ON u.user_id = t.uid
             WHERE u.user_id <> ?
             ORDER BY last_date DESC'
        );
        $stmt->execute([$userId, $userId, $userId, $userId, $userId, $userId, $userId, $userId]);
        $conversations = array_map(function ($c) {
            return [
                'user' => public_user($c),
                'last_message' => $c['last_message'],
                'last_date' => $c['last_date'],
                'unread' => (int)$c['unread'],
            ];
        }, $stmt->fetchAll());
        json_out(['conversations' => $conversations]);

    case 'messages':
        $userId = require_auth();
        $other = (int)get_param('other_id');
        if ($other <= 0) json_error('Kullanıcı bulunamadı.', 404);

        $stmt = $pdo->prepare(
            'SELECT message_id, sender_id, receiver_id, message_text, sent_at, read_status
             FROM message
             WHERE (sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?)
             ORDER BY sent_at ASC LIMIT 500'
        );
        $stmt->execute([$userId, $other, $other, $userId]);
        $messages = array_map(function ($m) {
            return [
                'message_id' => (int)$m['message_id'],
                'sender_id' => (int)$m['sender_id'],
                'receiver_id' => (int)$m['receiver_id'],
                'message_text' => $m['message_text'],
                'sent_at' => $m['sent_at'],
                'read_status' => (int)$m['read_status'],
            ];
        }, $stmt->fetchAll());

        $pdo->prepare('UPDATE message SET read_status = 1 WHERE sender_id = ? AND receiver_id = ? AND read_status = 0')
            ->execute([$other, $userId]);

        json_out(['messages' => $messages]);

    case 'send':
        $userId = require_auth();
        if ($method !== 'POST') json_error('Geçersiz istek yöntemi.', 405);

        $receiver = (int)post('receiver_id');
        $text = post('message_text');
        if ($receiver === $userId) json_error('Kendinize mesaj gönderemezsiniz.');
        if ($text === '' || mb_strlen($text, 'UTF-8') > 2000) json_error('Mesaj 1 - 2000 karakter arasında olmalı.');

        $stmt = $pdo->prepare('SELECT user_id FROM user WHERE user_id = ?');
        $stmt->execute([$receiver]);
        if (!$stmt->fetch()) json_error('Kullanıcı bulunamadı.', 404);

        $pdo->prepare('INSERT INTO message (sender_id, receiver_id, message_text, sent_at, read_status) VALUES (?, ?, ?, NOW(), 0)')
            ->execute([$userId, $receiver, $text]);
        json_out(['message' => 'Mesaj gönderildi.'], 201);

    default:
        json_error('Geçersiz işlem.', 404);
}