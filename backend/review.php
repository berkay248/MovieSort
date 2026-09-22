<?php
require __DIR__ . '/config.php';

$action = isset($_GET['action']) ? $_GET['action'] : '';
$method = $_SERVER['REQUEST_METHOD'];

switch ($action) {
    case 'save':
        $userId = require_auth();
        if ($method !== 'POST') json_error('Geçersiz istek yöntemi.', 405);

        $contentId = (int)post('content_id');
        $rating = (int)post('rating');
        $reviewText = post('review_text');

        if ($contentId <= 0) json_error('İçerik bulunamadı.');
        if ($rating < 1 || $rating > 10) json_error('Puan 1 ile 10 arasında olmalı.');
        if ($reviewText === '' || mb_strlen($reviewText, 'UTF-8') > 2000) {
            json_error('Yorum 1 - 2000 karakter arasında olmalı.');
        }

        $stmt = $pdo->prepare('SELECT content_id FROM content WHERE content_id = ?');
        $stmt->execute([$contentId]);
        if (!$stmt->fetch()) json_error('İçerik bulunamadı.', 404);

        $stmt = $pdo->prepare('SELECT review_id FROM review WHERE content_id = ? AND user_id = ?');
        $stmt->execute([$contentId, $userId]);
        $existing = $stmt->fetch();

        if ($existing) {
            $stmt = $pdo->prepare(
                'UPDATE review SET rating = ?, review_text = ?, created_at = NOW()
                 WHERE review_id = ?'
            );
            $stmt->execute([$rating, $reviewText, $existing['review_id']]);
            $created = false;
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO review (user_id, content_id, rating, review_text, created_at)
                 VALUES (?, ?, ?, ?, NOW())'
            );
            $stmt->execute([$userId, $contentId, $rating, $reviewText]);
            $created = true;

            log_activity($pdo, $userId, 'review', $contentId);

            $stmt = $pdo->prepare(
                'SELECT follower_id FROM follow WHERE followed_id = ? AND status = "approved"'
            );
            $stmt->execute([$userId]);
            foreach ($stmt->fetchAll() as $f) {
                notify_user($pdo, (int)$f['follower_id'], $userId, 'review');
            }
        }

        json_out([
            'message' => $created ? 'Yorumunuz eklendi.' : 'Yorumunuz güncellendi.',
            'created' => $created,
        ]);

    case 'delete':
        $userId = require_auth();
        if ($method !== 'POST') json_error('Geçersiz istek yöntemi.', 405);

        $contentId = (int)post('content_id');
        $stmt = $pdo->prepare('DELETE FROM review WHERE content_id = ? AND user_id = ?');
        $stmt->execute([$contentId, $userId]);
        json_out(['message' => 'Yorumunuz silindi.']);

    default:
        json_error('Geçersiz işlem.', 404);
}