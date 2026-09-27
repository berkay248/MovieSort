<?php
require __DIR__ . '/config.php';

$action = isset($_GET['action']) ? $_GET['action'] : '';
$method = $_SERVER['REQUEST_METHOD'];

function fetch_list_items(PDO $pdo, int $listId): array
{
    $stmt = $pdo->prepare(
        'SELECT ld.content_id, ld.rank_number, c.title, c.type, c.genre, c.release_year, c.cover_image, c.poster_path
         FROM list_detail ld
         JOIN content c ON c.content_id = ld.content_id
         WHERE ld.list_id = ?
         ORDER BY ld.rank_number ASC, ld.content_id ASC'
    );
    $stmt->execute([$listId]);
    $items = [];
    foreach ($stmt->fetchAll() as $row) {
        $items[] = [
            'content_id' => (int)$row['content_id'],
            'rank_number' => (int)$row['rank_number'],
            'title' => $row['title'],
            'type' => $row['type'],
            'genre' => $row['genre'],
            'release_year' => $row['release_year'],
            'cover_image' => $row['cover_image'],
            'poster_path' => $row['poster_path'],
        ];
    }
    return $items;
}

function save_order(PDO $pdo, int $listId, array $contentIds): void
{
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('DELETE FROM list_detail WHERE list_id = ?');
        $stmt->execute([$listId]);
        $ins = $pdo->prepare('INSERT INTO list_detail (list_id, content_id, rank_number) VALUES (?, ?, ?)');
        $rank = 1;
        foreach ($contentIds as $cid) {
            $ins->execute([$listId, (int)$cid, $rank++]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function can_view(PDO $pdo, int $listId, array $list, ?int $userId): bool
{
    if ($list['privacy_status'] === 'public') return true;
    return $userId !== null && (int)$list['user_id'] === $userId;
}

switch ($action) {
    case 'mylists':
        $userId = require_auth();
        $stmt = $pdo->prepare(
            'SELECT l.*,
                    (SELECT COUNT(*) FROM list_detail ld WHERE ld.list_id = l.list_id) AS item_count
             FROM list l
             WHERE l.user_id = ?
             ORDER BY l.list_id DESC'
        );
        $stmt->execute([$userId]);
        $lists = array_map(function ($l) {
            return [
                'list_id' => (int)$l['list_id'],
                'user_id' => (int)$l['user_id'],
                'list_name' => $l['list_name'],
                'privacy_status' => $l['privacy_status'],
                'item_count' => (int)$l['item_count'],
            ];
        }, $stmt->fetchAll());
        json_out(['lists' => $lists]);

    case 'public':
        $userIdParam = (int)get_param('user_id');
        $sql = 'SELECT l.*, u.user_name, u.user_surname, u.profile_photo,
                       (SELECT COUNT(*) FROM list_detail ld WHERE ld.list_id = l.list_id) AS item_count
                FROM list l
                JOIN user u ON u.user_id = l.user_id
                WHERE l.privacy_status = "public"';
        $params = [];
        if ($userIdParam > 0) {
            $sql .= ' AND l.user_id = ?';
            $params[] = $userIdParam;
        }
        $sql .= ' ORDER BY l.list_id DESC';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $lists = array_map(function ($l) {
            return [
                'list_id' => (int)$l['list_id'],
                'list_name' => $l['list_name'],
                'privacy_status' => $l['privacy_status'],
                'item_count' => (int)$l['item_count'],
                'owner' => public_user($l),
            ];
        }, $stmt->fetchAll());
        json_out(['lists' => $lists]);

    case 'get':
        $listId = (int)get_param('id');
        if ($listId <= 0) json_error('Liste bulunamadı.', 404);

        $stmt = $pdo->prepare(
            'SELECT l.*, u.user_name, u.user_surname, u.profile_photo, u.registration_date
             FROM list l JOIN user u ON u.user_id = l.user_id
             WHERE l.list_id = ?'
        );
        $stmt->execute([$listId]);
        $list = $stmt->fetch();
        if (!$list) json_error('Liste bulunamadı.', 404);

        $viewer = current_user_id();
        if (!can_view($pdo, $listId, $list, $viewer)) {
            json_error('Bu liste özel. Yalnızca sahibi görebilir.', 403);
        }

        json_out([
            'list' => [
                'list_id' => (int)$list['list_id'],
                'user_id' => (int)$list['user_id'],
                'list_name' => $list['list_name'],
                'privacy_status' => $list['privacy_status'],
                'owner' => public_user($list),
                'items' => fetch_list_items($pdo, $listId),
            ],
        ]);

    case 'create':
        $userId = require_auth();
        if ($method !== 'POST') json_error('Geçersiz istek yöntemi.', 405);

        $name = post('list_name');
        $privacy = post('privacy_status', 'public');
        if ($name === '' || mb_strlen($name, 'UTF-8') > 100) json_error('Geçerli bir liste adı girin.');
        if (!in_array($privacy, ['private', 'public'], true)) $privacy = 'public';

        $stmt = $pdo->prepare('INSERT INTO list (user_id, list_name, privacy_status) VALUES (?, ?, ?)');
        $stmt->execute([$userId, $name, $privacy]);
        json_out(['list_id' => (int)$pdo->lastInsertId(), 'message' => 'Liste oluşturuldu.'], 201);

    case 'delete':
        $userId = require_auth();
        if ($method !== 'POST') json_error('Geçersiz istek yöntemi.', 405);

        $listId = (int)post('list_id');
        $stmt = $pdo->prepare('SELECT list_id FROM list WHERE list_id = ? AND user_id = ?');
        $stmt->execute([$listId, $userId]);
        if (!$stmt->fetch()) json_error('Liste bulunamadı.', 404);

        $pdo->prepare('DELETE FROM list WHERE list_id = ?')->execute([$listId]);
        json_out(['message' => 'Liste silindi.']);

    case 'rename':
        $userId = require_auth();
        if ($method !== 'POST') json_error('Geçersiz istek yöntemi.', 405);

        $listId = (int)post('list_id');
        $name = post('list_name');
        if ($name === '' || mb_strlen($name, 'UTF-8') > 100) json_error('Geçerli bir liste adı girin.');

        $stmt = $pdo->prepare('SELECT list_id FROM list WHERE list_id = ? AND user_id = ?');
        $stmt->execute([$listId, $userId]);
        if (!$stmt->fetch()) json_error('Liste bulunamadı.', 404);

        $pdo->prepare('UPDATE list SET list_name = ? WHERE list_id = ?')->execute([$name, $listId]);
        json_out(['message' => 'Liste adı güncellendi.']);

    case 'setprivacy':
        $userId = require_auth();
        if ($method !== 'POST') json_error('Geçersiz istek yöntemi.', 405);

        $listId = (int)post('list_id');
        $privacy = post('privacy_status', 'public');
        if (!in_array($privacy, ['private', 'public'], true)) json_error('Geçersiz gizlilik durumu.');

        $stmt = $pdo->prepare('SELECT list_id FROM list WHERE list_id = ? AND user_id = ?');
        $stmt->execute([$listId, $userId]);
        if (!$stmt->fetch()) json_error('Liste bulunamadı.', 404);

        $pdo->prepare('UPDATE list SET privacy_status = ? WHERE list_id = ?')->execute([$privacy, $listId]);
        json_out(['message' => 'Gizlilik durumu güncellendi.']);

    case 'additem':
        $userId = require_auth();
        if ($method !== 'POST') json_error('Geçersiz istek yöntemi.', 405);

        $listId = (int)post('list_id');
        $contentId = (int)post('content_id');
        if ($contentId <= 0) json_error('İçerik bulunamadı.');

        $stmt = $pdo->prepare('SELECT list_id FROM list WHERE list_id = ? AND user_id = ?');
        $stmt->execute([$listId, $userId]);
        if (!$stmt->fetch()) json_error('Liste bulunamadı.', 404);

        $stmt = $pdo->prepare('SELECT content_id FROM content WHERE content_id = ?');
        $stmt->execute([$contentId]);
        if (!$stmt->fetch()) json_error('İçerik bulunamadı.', 404);

        $items = array_column(fetch_list_items($pdo, $listId), 'content_id');
        if (in_array($contentId, $items, true)) json_error('Bu içerik zaten listede.');

        $items[] = $contentId;
        save_order($pdo, $listId, $items);
        log_activity($pdo, $userId, 'list_item_add', $contentId);
        json_out(['message' => 'İçerik listeye eklendi.']);

    case 'removeitem':
        $userId = require_auth();
        if ($method !== 'POST') json_error('Geçersiz istek yöntemi.', 405);

        $listId = (int)post('list_id');
        $contentId = (int)post('content_id');

        $stmt = $pdo->prepare('SELECT list_id FROM list WHERE list_id = ? AND user_id = ?');
        $stmt->execute([$listId, $userId]);
        if (!$stmt->fetch()) json_error('Liste bulunamadı.', 404);

        $items = array_column(fetch_list_items($pdo, $listId), 'content_id');
        $items = array_values(array_filter($items, fn($c) => (int)$c !== $contentId));
        save_order($pdo, $listId, $items);
        json_out(['message' => 'İçerik listeden çıkarıldı.']);

    case 'reorder':
        $userId = require_auth();
        if ($method !== 'POST') json_error('Geçersiz istek yöntemi.', 405);

        $listId = (int)post('list_id');
        $contentId = (int)post('content_id');
        $newRank = max(1, (int)post('new_rank'));

        $stmt = $pdo->prepare('SELECT list_id FROM list WHERE list_id = ? AND user_id = ?');
        $stmt->execute([$listId, $userId]);
        if (!$stmt->fetch()) json_error('Liste bulunamadı.', 404);

        $items = array_column(fetch_list_items($pdo, $listId), 'content_id');
        $pos = array_search($contentId, $items, true);
        if ($pos === false) json_error('İçerik listede yok.');
        array_splice($items, $pos, 1);
        array_splice($items, max(0, min($newRank - 1, count($items))), 0, [$contentId]);

        save_order($pdo, $listId, $items);
        json_out(['message' => 'Sıralama güncellendi.', 'items' => fetch_list_items($pdo, $listId)]);

    default:
        json_error('Geçersiz işlem.', 404);
}