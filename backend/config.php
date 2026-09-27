<?php
declare(strict_types=1);

const DB_HOST = '127.0.0.1';
const DB_USER = 'root';
const DB_PASS = '';
const DB_NAME = 'mysortdb';

/* İndirilen afişlerin kaydedileceği klasör (web üzerinden erişilebilir olmalı) */
const POSTER_DIR = __DIR__ . '/../frontend/img/posters';
const POSTER_URL_BASE = '/MySort/frontend/img/posters';

/* Film/Dizi/Bilim Kurgu için TMDB kullanmak istersen API anahtarını buraya yazın.
   Boş bırakılırsa sistem otomatik olarak Wikipedia görsel aramasına düşer. */
const TMDB_API_KEY = '';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Veritabanı bağlantı hatası. XAMPP MySQL çalışıyor mu?'], JSON_UNESCAPED_UNICODE);
    exit;
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function json_out($data, int $code = 200): void
{
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function json_error(string $message, int $code = 400): void
{
    json_out(['error' => $message], $code);
}

function current_user_id(): ?int
{
    return $_SESSION['user_id'] ?? null;
}

function require_auth(): int
{
    $id = current_user_id();
    if ($id === null) {
        json_error('Bu işlem için giriş yapmanız gerekiyor.', 401);
    }
    return $id;
}

function require_admin(): int
{
    global $pdo;
    $id = current_user_id();
    if ($id === null) {
        json_error('Bu işlem için giriş yapmanız gerekiyor.', 401);
    }
    $stmt = $pdo->prepare('SELECT is_admin FROM user WHERE user_id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row || (int)$row['is_admin'] !== 1) {
        json_error('Bu işlem için yönetici (admin) yetkisi gerekiyor.', 403);
    }
    return $id;
}

function post(string $key, $default = '')
{
    return trim((string)($_POST[$key] ?? $default));
}

function get_param(string $key, $default = '')
{
    return trim((string)($_GET[$key] ?? $default));
}

function public_user(array $row): array
{
    return [
        'user_id' => (int)$row['user_id'],
        'user_name' => $row['user_name'],
        'user_surname' => $row['user_surname'],
        'profile_photo' => $row['profile_photo'],
        'registration_date' => $row['registration_date'] ?? null,
    ];
}

function content_shape(array $row): array
{
    return [
        'content_id' => (int)$row['content_id'],
        'title' => $row['title'],
        'type' => $row['type'],
        'genre' => $row['genre'],
        'release_year' => $row['release_year'],
        'summary' => $row['summary'],
        'cover_image' => $row['cover_image'],
        'poster_path' => $row['poster_path'] ?? '',
        'avg_rating' => isset($row['avg_rating']) && $row['avg_rating'] !== null ? round((float)$row['avg_rating'], 1) : null,
        'review_count' => (int)($row['review_count'] ?? 0),
    ];
}

function log_activity(PDO $pdo, int $userId, string $actionType, int $contentId): void
{
    $stmt = $pdo->prepare('INSERT INTO activity (user_id, action_type, content_id, date) VALUES (?, ?, ?, NOW())');
    $stmt->execute([$userId, $actionType, $contentId]);
}

function notify_user(PDO $pdo, int $recipientId, int $senderId, string $type): void
{
    $stmt = $pdo->prepare('INSERT INTO notification (recipient_id, sender_id, notification_type, read_status, date) VALUES (?, ?, ?, 0, NOW())');
    $stmt->execute([$recipientId, $senderId, $type]);
}