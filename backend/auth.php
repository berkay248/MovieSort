<?php
require __DIR__ . '/config.php';

$action = isset($_GET['action']) ? $_GET['action'] : '';
$method = $_SERVER['REQUEST_METHOD'];

switch ($action) {
    case 'register':
        if ($method !== 'POST') json_error('Geçersiz istek yöntemi.', 405);

        $name = post('user_name');
        $surname = post('user_surname');
        $email = post('email');
        $password = post('password');
        $confirm = post('password_confirm');

        if ($name === '' || $surname === '' || $email === '' || $password === '') {
            json_error('Tüm alanları doldurun.');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            json_error('Geçerli bir e-posta adresi girin.');
        }
        if (strlen($password) < 6) {
            json_error('Şifre en az 6 karakter olmalı.');
        }
        if ($password !== $confirm) {
            json_error('Şifreler birbiriyle eşleşmiyor.');
        }

        $stmt = $pdo->prepare('SELECT user_id FROM user WHERE email = ?');
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            json_error('Bu e-posta adresi zaten kayıtlı.');
        }

        $stmt = $pdo->prepare(
            'INSERT INTO user (user_name, user_surname, email, password, profile_photo, registration_date)
             VALUES (?, ?, ?, ?, ?, NOW())'
        );
        $stmt->execute([
            $name,
            $surname,
            $email,
            password_hash($password, PASSWORD_DEFAULT),
            'avatar' . random_int(1, 6),
        ]);

        $userId = (int)$pdo->lastInsertId();
        $_SESSION['user_id'] = $userId;
        json_out(['user_id' => $userId, 'message' => 'Kayıt başarılı.'], 201);

    case 'login':
        if ($method !== 'POST') json_error('Geçersiz istek yöntemi.', 405);

        $email = post('email');
        $password = post('password');
        if ($email === '' || $password === '') {
            json_error('E-posta ve şifre girin.');
        }

        $stmt = $pdo->prepare('SELECT * FROM user WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password'])) {
            json_error('E-posta veya şifre hatalı.', 401);
        }

        $_SESSION['user_id'] = (int)$user['user_id'];
        json_out([
            'user_id' => (int)$user['user_id'],
            'is_admin' => (int)($user['is_admin'] ?? 0),
            'message' => 'Giriş başarılı.',
        ]);

    case 'logout':
        if ($method !== 'POST') json_error('Geçersiz istek yöntemi.', 405);
        $_SESSION['user_id'] = null;
        session_destroy();
        json_out(['message' => 'Çıkış yapıldı.']);

    case 'me':
        $id = current_user_id();
        if (!$id) json_out(['user' => null]);

        $stmt = $pdo->prepare(
            'SELECT user_id, user_name, user_surname, email, profile_photo, registration_date, is_admin
             FROM user WHERE user_id = ?'
        );
        $stmt->execute([$id]);
        $user = $stmt->fetch();
        if (!$user) json_out(['user' => null]);

        $user['user_id'] = (int)$user['user_id'];
        $user['is_admin'] = (int)$user['is_admin'];
        json_out(['user' => $user]);

    default:
        json_error('Geçersiz işlem.', 404);
}